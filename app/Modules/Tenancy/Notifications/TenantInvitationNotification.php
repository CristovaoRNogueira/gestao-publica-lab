<?php

namespace App\Modules\Tenancy\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use App\Modules\Tenancy\Models\TenantInvitation;

class TenantInvitationNotification extends Notification implements ShouldQueue
{
    use Queueable;

    private ?TenantInvitation $loadedInvitation = null;

    public function __construct(
        public readonly int $invitation_id,
        public readonly string $token
    ) {
    }

    public function shouldSend(object $notifiable, string $channel): bool
    {
        $this->loadedInvitation = TenantInvitation::with(['tenant', 'inviter'])->find($this->invitation_id);

        if (!$this->loadedInvitation) {
            return false;
        }

        if ($this->loadedInvitation->status !== 'pending' || $this->loadedInvitation->expires_at->isPast()) {
            return false;
        }

        if (hash('sha256', $this->token) !== $this->loadedInvitation->token_hash) {
            return false;
        }

        return true;
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        if (!$this->loadedInvitation) {
            $this->loadedInvitation = TenantInvitation::with(['tenant', 'inviter'])->findOrFail($this->invitation_id);
        }

        $tenantName = $this->loadedInvitation->tenant->name;
        $inviterName = $this->loadedInvitation->inviter->name;
        $url = url('/invites/' . $this->token);

        return (new MailMessage)
            ->subject("Convite para participar de {$tenantName}")
            ->line("Você foi convidado por {$inviterName} para participar de {$tenantName}.")
            ->action('Aceitar Convite', $url)
            ->line("Este convite expira em " . $this->loadedInvitation->expires_at->format('d/m/Y H:i') . ".");
    }
}
