<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TenantSuccessMail extends Mailable
{
    use Queueable, SerializesModels;

    public $tenant_name;
    public $admin_name;
    public $admin_email;
    public $folder_path;
    public $subdomain;
    public $login_url;
    public $ssh_username;
    public $ssh_password;
    public $ssh_port;
    public $chroot_path;

    /**
     * Create a new message instance.
     */
    public function __construct($tenant_name, $admin_name, $admin_email, $folder_path, $subdomain, $login_url, $ssh_username, $ssh_password, $ssh_port = 22, $chroot_path = null)
    {
        $this->tenant_name = $tenant_name;
        $this->admin_name = $admin_name;
        $this->admin_email = $admin_email;
        $this->folder_path = $folder_path;
        $this->subdomain = $subdomain;
        $this->login_url = $login_url;
        $this->ssh_username = $ssh_username;
        $this->ssh_password = $ssh_password;
        $this->ssh_port = $ssh_port;
        $this->chroot_path = $chroot_path;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Tenant Success Mail',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            markdown: 'emails.tenant.success',
            with: [
                'tenant_name' => $this->tenant_name,
                'admin_name' => $this->admin_name,
                'admin_email' => $this->admin_email,
                'folder_path' => $this->folder_path,
                'subdomain' => $this->subdomain,
                'login_url' => $this->login_url,
                'ssh_username' => $this->ssh_username,
                'ssh_password' => $this->ssh_password,
                'ssh_port' => $this->ssh_port,
                'chroot_path' => $this->chroot_path,
            ]
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
