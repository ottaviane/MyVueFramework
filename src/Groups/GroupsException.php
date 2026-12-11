<?php

/** File: src/Groups/GroupsException.php — Versione componente: 0.2.1 — 2026-12-07.
 * Gruppi espliciti, gerarchia organizzativa e contratti HOST.
 * API e limiti: GROUPS_API.md; modulo opt-in, nessuna migrazione automatica.
 */

namespace MyVueFramework\Groups;

use Symfony\Component\HttpKernel\Exception\HttpException;

final class GroupsException extends HttpException
{
    public function __construct(public readonly string $reason, int $status = 422, public readonly array $parameters = [])
    {
        parent::__construct($status, 'MyGroups: '.$reason);
    }

    /** Presentazione pubblica del codice applicativo esistente; nessun messaggio tecnico esposto. */
    public function presentation(bool $developer = false): array
    {
        $safe=[];
        foreach(['user','group','ability'] as $key)if(isset($this->parameters[$key])&&is_string($this->parameters[$key]))$safe[$key]=mb_substr(preg_replace('/[\x00-\x1f\x7f]/u','',$this->parameters[$key]),0,160);
        $user=isset($safe['user'])?'«'.$safe['user'].'»':'questo utente';
        $group=isset($safe['group'])?'«'.$safe['group'].'»':'questo gruppo';
        [$message,$resolution]=match($this->reason){
            'disattivazione-utente-corrente'=>["Non puoi disattivare $user perché è l’account con cui hai effettuato l’accesso.",'Accedi con un altro account DEVELOPER abilitato per eseguire questa operazione.'],
            'eliminazione-utente-corrente'=>["Non puoi eliminare $user perché è l’account con cui hai effettuato l’accesso.",'Accedi con un altro account DEVELOPER abilitato; restano necessari consenso HOST e controllo dei riferimenti applicativi.'],
            'ultimo-developer-abilitato','ultimo-account-autenticabile-protetto'=>['L’operazione lascerebbe l’applicativo senza uno sviluppatore abilitato e utilizzabile.','Predisponi prima un altro account DEVELOPER con credenziali valide e accesso effettivo.'],
            'verificare-accesso-del-developer-sostituto'=>["Non puoi disattivare o eliminare $user: manca un sostituto DEVELOPER con accesso verificato.",'Fai eseguire al sostituto un nuovo login e l’accesso al centro Developer, poi riprova.'],
            'slug-duplicato-nello-stesso-padre'=>["Esiste già un gruppo $group in questa posizione con lo stesso nome nel percorso.",'Scegli un altro nome o, nelle impostazioni avanzate, un diverso nome nel percorso.'],
            'gerarchia-circolare'=>["Non puoi spostare $group all’interno di sé stesso o di un suo sottogruppo.",'Scegli un gruppo esterno alla sua discendenza oppure la radice.'],
            'operazione-non-autorizzata'=>[isset($safe['ability'])&&$safe['ability']==='groups_structure'?'Non disponi dell’autorizzazione necessaria per modificare la struttura dei gruppi.':'Non disponi dell’autorizzazione necessaria per questa operazione.',$developer?'La prerogativa DEVELOPER non sostituisce le protezioni HOST: verifica la disponibilità del modulo e i vincoli dell’operazione.':'Rivolgiti a un DEVELOPER dell’applicativo.'],
            'revisione-modificata-rileggere','appartenenza-cambiata-rileggere'=>['I dati sono stati modificati da un’altra richiesta.','Aggiorna la vista, verifica lo stato corrente e riprova se necessario.'],
            'rimuovere-prima-sottogruppi-e-appartenenze'=>["Non puoi eliminare $group perché contiene sottogruppi o appartenenze.",'Rimuovi prima gli elementi collegati, preservando gli account utenti.'],
            'revisione-riferimenti-host-necessaria'=>['L’eliminazione non è disponibile: manca il controllo dei riferimenti applicativi.',$developer?'Predisponi myvue-framework.groups.references in config/myvue-framework.php con un controllo HOST dei riferimenti al gruppo. Non forzare l’eliminazione.':'Chiedi a un DEVELOPER di predisporre il controllo dei riferimenti applicativi.'],
            'riferimenti-applicativi-presenti'=>['L’elemento è ancora utilizzato dall’applicativo.','Verifica e risolvi i collegamenti prima di riprovare l’eliminazione.'],
            'gruppo-di-sistema-protetto','nessun-sottogruppo-sotto-admin-o-developer'=>['La struttura dei gruppi ADMIN e DEVELOPER è protetta.','Usa un gruppo ordinario per organizzare sottogruppi e strutture.'],
            'identificativo-simbolico-duplicato'=>['L’identificativo nel codice è già utilizzato da un altro gruppo.','Scegli un identificativo diverso nelle impostazioni avanzate.'],
            'confermare-cambio-enum-conseguenze-codice'=>['Il cambio dell’identificativo nel codice richiede una conferma esplicita.','Verifica i riferimenti nel codice e conferma nelle impostazioni avanzate.'],
            'utente-non-abilitato'=>["Non puoi assegnare un’appartenenza a $user perché è disabilitato.",'Verifica prima se l’account debba essere riabilitato.'],
            'utente-host-non-trovato','gruppo-non-trovato'=>['L’elemento selezionato non è più disponibile.','Aggiorna la vista prima di proseguire.'],
            'eliminazione-utenti-non-disponibile'=>['L’eliminazione fisica degli account non è stata predisposta dall’applicativo.', $developer ? $this->deletionRequirements() : 'Chiedi a un DEVELOPER di verificare il consenso HOST e il controllo dei riferimenti applicativi.'],
            'riferimenti-utenti-presenti'=>[is_int($this->parameters['references_count']??null)&&$this->parameters['references_count']>0?'Il controllo HOST segnala '.$this->parameters['references_count'].' riferimenti applicativi ancora collegati all’account.':'Il controllo HOST non ha confermato l’assenza di riferimenti applicativi all’account.', $developer ? 'Verifica il risultato del callback myvue-framework.users.references nella configurazione HOST config/myvue-framework.php. Risolvi i collegamenti indicati dal controllo applicativo prima di riprovare; non disabilitare il controllo.' : 'Chiedi a un DEVELOPER di verificare i collegamenti applicativi dell’account prima di eliminarlo.'],
            'identificativo-riservato','identita-riservata-al-backend','identita-immutabile','identita-di-sistema-riservata'=>['Gli identificativi riservati o immutabili dei gruppi non possono essere modificati.','Modifica soltanto le proprietà consentite del gruppo ordinario.'],
            'identificativo-simbolico-non-valido'=>['L’identificativo nel codice non rispetta il formato previsto.','Usa lettere maiuscole, numeri e underscore, iniziando con una lettera.'],
            'padre-mancante','padre-import-mancante','destinazione-non-valida','destinazione-ordinamento-non-valida'=>['La posizione di destinazione non è valida o non è più disponibile.','Aggiorna l’albero e scegli una posizione esistente.'],
            'ordine-gruppi-di-sistema-protetto','gruppi-di-sistema-import-protetti'=>['L’operazione cambierebbe la struttura protetta di ADMIN o DEVELOPER.','Mantieni i gruppi di sistema nelle loro posizioni e modifica i gruppi ordinari.'],
            'conferma-eliminazione-non-valida'=>['La conferma non corrisponde al gruppo da eliminare.','Aggiorna la scheda e conferma l’identificativo del gruppo corrente.'],
            'documento-gruppi-non-valido','uuid-import-non-valido-o-duplicato','enum-o-slug-import-duplicato'=>['Il documento da importare contiene una struttura o identificativi non validi o duplicati.','Correggi il documento e verifica di nuovo l’anteprima prima di applicarlo.'],
            'modulo-non-attivo','storage-gruppi-non-disponibile','storage-account-non-disponibile','stato-non-inizializzato','attivare-prima-il-catalogo-myconfig'=>['L’infrastruttura richiesta per questa operazione non è pronta.',$developer?'Verifica i moduli abilitati in config/myvue-modules.php e la diagnostica myvue:doctor per schema e catalogo.':'Chiedi a un DEVELOPER di verificare attivazione, schema e catalogo dei moduli.'],
            'connessioni-host-non-coerenti','operazione-transazionale-richiesta'=>['La configurazione del database non consente di garantire questa operazione in sicurezza.',$developer?'Verifica le connessioni degli adapter utenti, gruppi e MyConfig in config/myvue-framework.php: devono condividere una connessione transazionale.':'Chiedi a un DEVELOPER di verificare la connessione condivisa e il supporto alle transazioni.'],
            default=>['La richiesta non è stata accettata dal servizio.','Aggiorna la vista e verifica i requisiti dell’operazione; se il problema persiste, contatta il responsabile.'],
        };
        return ['errorFormat'=>'myvue.application','reason'=>$this->reason,'message'=>$message,'resolution'=>$resolution,'parameters'=>$safe];
    }
    private function deletionRequirements(): string
    {
        $steps=[];
        if($this->parameters['missing_adapter']??false)$steps[]='un adapter myvue-framework.users.adapter che implementi MyVueFramework\\Users\\Contracts\\DeletesUsers';
        if($this->parameters['missing_consent']??false)$steps[]='il consenso esplicito myvue-framework.users.allow_delete=true';
        if($this->parameters['missing_references']??false)$steps[]='un callback myvue-framework.users.references che verifichi i riferimenti HOST e restituisca [] soltanto quando assenti';
        if(!$steps)$steps[]='la capability delete dell’adapter HOST e la sua implementazione del controllo dei riferimenti';
        return 'In config/myvue-framework.php verifica: '.implode('; ',$steps).'. Prima di abilitare l’eliminazione fisica, verifica vincoli del database, dati collegati e policy di conservazione. Il ruolo DEVELOPER non abilita automaticamente questa operazione.';
    }

}
