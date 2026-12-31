<?php

declare(strict_types=1);

namespace App\ClientPortal\Support\Outreach;

use App\Accounts\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Config;

/**
 * Who a client email comes from: the firm by name, a person for replies.
 *
 * Clients know their accountant, not this platform. The address stays ours,
 * because sending from the firm's own domain would fail its SPF and DKIM.
 */
final readonly class ClientMail
{
    public function __construct(
        public string $firmName,
        public ?string $contactName = null,
        public ?string $contactEmail = null,
    ) {}

    public static function from(string $firmName, ?User $contact): self
    {
        return new self($firmName, $contact?->name, $contact?->email);
    }

    public function message(): MailMessage
    {
        $message = (new MailMessage)
            ->from(Config::string('mail.from.address'), $this->firmName)
            ->markdown('notifications::email', ['firmName' => $this->firmName])
            ->salutation(__('Kind regards,')."  \n".($this->contactName === null
                ? $this->firmName
                : $this->contactName."  \n".$this->firmName));

        if ($this->contactEmail !== null) {
            $message->replyTo($this->contactEmail, $this->contactName);
        }

        return $message;
    }
}
