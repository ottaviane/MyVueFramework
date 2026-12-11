<?php
/** File: src/Auth/Managed/VerificationListener.php — 0.1.0 — 2026-12-06.
 * Listener nativo Laravel rispettoso dell’opt-in email nei soli flussi gestiti.
 * Eventi Registered esterni a MyAuth continuano a seguire la policy HOST originale.
 */
namespace MyVueFramework\Auth\Managed;
final class VerificationListener extends \Illuminate\Auth\Listeners\SendEmailVerificationNotification
{
    public function handle($event)
    {
        if (request()->attributes->get('myvue.managed-auth') && request()->routeIs('register.store') && !app(AuthPolicy::class)->feature('email_verification')) return;
        parent::handle($event);
    }
}
