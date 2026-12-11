<?php
/** File: src/Mail/MailController.php — 0.2.1 — 2026-12-07.
 * Diagnosi SMTP sanitizzata e invio di prova con Gate HOST; nessuna lettura segreti HTTP.
 */
namespace MyVueFramework\Mail;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class MailController
{
    public function handle(Request $request, MyMailService $mail)
    {
        $ability = config('myvue-framework.mail.ability');
        if(config('myvue-framework.administration.enabled')) {
            app(\MyVueFramework\Groups\GroupsService::class)->authorize($request->user(),'developer');
            if (is_string($ability) && $ability!=='' && Gate::has($ability)) abort_unless(Gate::forUser($request->user())->allows($ability),403);
        }
        else abort_unless(is_string($ability) && $ability !== '' && Gate::allows($ability), 403);
        try {
            $result = $request->isMethod('get') ? $mail->check()
                : $mail->sendTest($request->validate(['recipient' => ['required','email','max:254']])['recipient'], (string) $request->user()->getAuthIdentifier());
            return response()->json($result)->header('Cache-Control', 'no-store, private');
        } catch (\RuntimeException $error) { return response()->json(['message' => $error->getMessage()], 422)->header('Cache-Control', 'no-store, private'); }
    }
}
