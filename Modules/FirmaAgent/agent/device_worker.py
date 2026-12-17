"""Accesso PKCS#11 seriale, limitato e indipendente dalla cancellazione HTTP.

La Future pubblica cancella soltanto lavori non iniziati. Il lavoro già attivo
mantiene thread e risorse fino al ritorno della funzione sincrona.
"""

import asyncio
from concurrent.futures import Future, ThreadPoolExecutor
from dataclasses import dataclass
import threading


class DeviceBusy(RuntimeError):
    pass


class DeviceClosed(RuntimeError):
    pass


@dataclass(eq=False)
class _Job:
    future: Future
    function: object
    args: tuple

    def clear(self):
        self.function = None
        self.args = ()


class DeviceWorker:
    def __init__(self, max_jobs=8):
        if max_jobs < 1:
            raise ValueError("max_jobs deve essere positivo")
        self._executor = ThreadPoolExecutor(max_workers=1, thread_name_prefix="FirmaAgent-device")
        self._lock = threading.Lock()
        self._jobs = set()
        self._max_jobs = max_jobs
        self._closed = False

    @property
    def busy(self):
        with self._lock:
            return bool(self._jobs)

    def submit(self, function, *args, idle_only=False):
        with self._lock:
            if self._closed:
                raise DeviceClosed
            if len(self._jobs) >= self._max_jobs or (idle_only and self._jobs):
                raise DeviceBusy
            job = _Job(Future(), function, args)
            self._jobs.add(job)
            # Un lavoro annullato in coda libera subito i riferimenti a PIN/PDF,
            # ma conserva il posto fino al passaggio del worker: coda limitata
            # anche sotto ripetute cancellazioni.
            job.future.add_done_callback(lambda future: job.clear() if future.cancelled() else None)
            try:
                self._executor.submit(self._execute, job)
            except BaseException:
                self._jobs.remove(job)
                job.clear()
                raise
        return job.future

    def _execute(self, job):
        active = job.future.set_running_or_notify_cancel()
        result, failure = None, None
        try:
            if active:
                try:
                    result = job.function(*job.args)
                except BaseException as exc:
                    failure = exc
        finally:
            job.clear()
            with self._lock:
                self._jobs.remove(job)
        # Il completamento pubblico segue il rilascio del bookkeeping: un
        # secondo job idle_only non osserva occupato un lavoro già terminato.
        if active:
            if failure is not None:
                job.future.set_exception(failure)
            else:
                job.future.set_result(result)

    async def run(self, function, *args, idle_only=False):
        return await asyncio.wrap_future(self.submit(function, *args, idle_only=idle_only))

    def close(self):
        with self._lock:
            self._closed = True
            pending = tuple(self._jobs)
        for job in pending:
            job.future.cancel()
        # Non interrompe sessioni attive. I wrapper dei lavori annullati drenano
        # la coda senza chiamare il dispositivo; attende la chiusura del lavoro.
        self._executor.shutdown(wait=True)
