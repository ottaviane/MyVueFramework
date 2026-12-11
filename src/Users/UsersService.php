<?php

/** File: src/Users/UsersService.php — Versione componente: 0.5.1 — 2026-12-07.
 * Infrastruttura amministrativa opt-in; contratti, sicurezza e limiti in ADMINISTRATION_API.md.
 */

namespace MyVueFramework\Users;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Support\Facades\Password;
use MyVueFramework\Administration\AccountLifecycle;
use MyVueFramework\Groups\GroupsService;
use MyVueFramework\Groups\SystemGroups;
use MyVueFramework\Mail\MyMailService;
use MyVueFramework\Users\Contracts\UserAdministration;

final class UsersService
{
    public function __construct(public readonly UserAdministration $adapter, private GroupsService $groups) {}

    public function listing(Authenticatable $actor, array $filters): array
    {
        $this->groups->authorize($actor, 'users_manage');
        $listing = $this->adapter->listing($filters);
        foreach ($listing['data'] as &$row) {
            $privileged = (bool) array_intersect($row['groups'] ?? [], [SystemGroups::ADMIN->value, SystemGroups::DEVELOPER->value]);
            $row['canManage'] = $this->groups->isDeveloper($actor) || (! $privileged && ! config('myvue-framework.groups.users.protected_resolver'));
        }unset($row);

        return $listing + ['capabilities' => $this->adapter->capabilities(), 'revision' => $this->groups->revision()];
    }

    public function find(string $id): Authenticatable
    {
        return $this->groups->users->find($id) ?? abort(404);
    }

    public function create(Authenticatable $actor, array $data, #[\SensitiveParameter] string $password, int $revision, ?string $groupUuid = null): array
    {
        $this->groups->authorize($actor, 'users_manage');

        return $this->groups->administrationMutation($actor, $revision, function () use ($actor, $data, $password, $groupUuid) {
            $user = $this->adapter->create($data, $password);
            app(\MyVueFramework\Auth\Managed\IdentityOrigins::class)->claim($user,'LOCAL');
            if($groupUuid)$this->groups->assignCreatedUser($actor,$groupUuid,(string)$user->getAuthIdentifier());

            return $this->adapter->describe($user);
        });
    }

    public function update(Authenticatable $actor, string $id, array $data, int $revision): array
    {
        $target = $this->find($id);

        return $this->groups->accountMutation($actor, $target, function () use ($id, $data) {
            $user = $this->groups->users->find($id, true) ?? abort(404);
            $this->adapter->update($user, $data);
            app(AccountLifecycle::class)->invalidateProof($id);
            app(AccountLifecycle::class)->assertAccess();

            return $this->adapter->describe($user);
        }, $revision);
    }

    /** Stesse verifiche delle scritture, proiettate senza lock/scritture per i controlli preventivi. */
    public function operationAvailability(Authenticatable $actor,Authenticatable $target): array
    {
        $can=$this->groups->isDeveloper($actor)||(!$this->groups->protectedAccount($target)&&$this->groups->allows($actor,'users_manage'));
        $result=[];
        foreach(['status','delete'] as $operation){
            try{
                $this->groups->authorize($actor,$this->groups->protectedAccount($target)?'developer':'users_manage');
                if(!$can)throw new \MyVueFramework\Groups\GroupsException('operazione-non-autorizzata',403);
                $this->assertAccountRemoval($actor,$target,$operation==='status'&&!$this->groups->users->enabled($target),$operation==='status',false);
                if($operation==='delete')$this->assertDeletionAvailable();
                $result[$operation]=['allowed'=>true];
            }catch(\MyVueFramework\Groups\GroupsException $e){$result[$operation]=['allowed'=>false]+$e->presentation($this->groups->isDeveloper($actor));}
        }
        return $result;
    }

    private function assertAccountRemoval(Authenticatable $actor,Authenticatable $user,bool $enabled,bool $status,bool $locking): void
    {
        if($enabled)return;
        $id=(string)$user->getAuthIdentifier();
        $name=$this->groups->users->describe($user)['label'];
        if(method_exists($user,'getAttribute'))$name=$user->getAttribute(app(\MyVueFramework\Auth\LoginIdentifiers::class)->column('username'))?:$name;
        $params=['user'=>(string)$name];
        if((string)$actor->getAuthIdentifier()===$id)throw new \MyVueFramework\Groups\GroupsException($status?'disattivazione-utente-corrente':'eliminazione-utente-corrente',422,$params);
        $life=app(AccountLifecycle::class);
        try{
            // Il flag bootstrap non modifica le prerogative né gli invarianti di continuità.
            $life->assertAccess(exclude:$id,lockUsers:$locking);
        }catch(\MyVueFramework\Groups\GroupsException $e){throw new \MyVueFramework\Groups\GroupsException($e->reason,$e->getStatusCode(),$params);}
    }

    /** Il consenso HOST e il controllo riferimenti rimangono obbligatori, anche per DEVELOPER. */
    private function assertDeletionAvailable(): void
    {
        $params=[];
        if(!$this->adapter instanceof \MyVueFramework\Users\Contracts\DeletesUsers)$params['missing_adapter']=true;
        if($this->adapter instanceof EloquentUserAdministration){
            $params['missing_consent']=config('myvue-framework.users.allow_delete')!==true;
            $params['missing_references']=!is_callable(config('myvue-framework.users.references'));
        }
        if(!$this->adapter instanceof \MyVueFramework\Users\Contracts\DeletesUsers||!($this->adapter->capabilities()['delete']??false))
            throw new \MyVueFramework\Groups\GroupsException('eliminazione-utenti-non-disponibile',403,$params);
    }

    public function status(Authenticatable $actor, string $id, bool $enabled, int $revision): void
    {
        $target = $this->find($id);
        $this->groups->accountMutation($actor, $target, function () use ($actor, $id, $enabled) {
            $user = $this->groups->users->find($id, true) ?? abort(404);
            $life = app(AccountLifecycle::class);
            $this->assertAccountRemoval($actor,$user,$enabled,true,true);
            $this->adapter->setEnabled($user, $enabled);
            $this->groups->clear();
            $life->assertAccess();
            $life->invalidateProof($id);
        }, $revision);
    }

    public function delete(Authenticatable $actor,string $id,int $revision): array
    {
        return $this->groups->accountMutation($actor,$this->find($id),function()use($actor,$id){
            $user=$this->groups->users->find($id,true)??abort(404);$life=app(AccountLifecycle::class);
            $this->assertAccountRemoval($actor,$user,false,false,true);
            $this->assertDeletionAvailable();
            $this->groups->store->memberships()->where('user_id',$id)->delete();
            $this->adapter->delete($user);
            $life->table()->where('user_id',$id)->delete();$this->groups->clear();$life->assertAccess();
            return ['message'=>'Account eliminato.'];
        },$revision);
    }

    /** Broker/notification nativi; nessuna password generata o restituita. */
    public function notification(Authenticatable $actor, string $id, string $operation, int $revision): array
    {
        $target = $this->find($id);
        $cap = $this->adapter->capabilities();

        return $this->groups->accountMutation($actor, $target, function () use ($target, $operation, $cap) {
            $target = $this->groups->users->find((string) $target->getAuthIdentifier(), true) ?? abort(404);
            abort_unless($this->adapter->mode($target) === 'LOCAL', 422, 'Le credenziali LDAP sono gestite dalla directory.');
            abort_unless(config('myvue-framework.mail.enabled') && app(MyMailService::class)->check()['ready'], 422, 'Configurazione email non disponibile.');
            if ($operation === 'reset') {
                abort_unless($cap['passwordReset'] && $target instanceof CanResetPassword, 422, 'Recupero password non supportato.');
                $status = Password::broker(config('myvue-framework.users.password_broker'))->sendResetLink([config('myvue-framework.users.email_column', 'email') => $target->getEmailForPasswordReset()]);
                abort_unless($status === Password::RESET_LINK_SENT, 422, 'Invio non completato: controllare broker, limite richieste e posta.');
            } else {
                abort_unless($cap['verifyEmail'] && $target instanceof MustVerifyEmail, 422, 'Verifica email non supportata.');
                $target->sendEmailVerificationNotification();
            }

            return ['message' => 'Richiesta consegnata al sistema email Laravel.'];
        }, $revision);
    }
}
