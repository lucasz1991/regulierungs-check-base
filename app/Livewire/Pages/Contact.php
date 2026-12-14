<?php

namespace App\Livewire\Pages;

use App\Notifications\ContactFormSubmitted;
use Exception;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class Contact extends Component
{
    public $name;
    public $email;
    public $subject;
    public $message;

    public function send(): void
    {
        try {
            $contact = $this->validate([
                'name' => ['required', 'string', 'max:255', 'regex:/^[a-zA-ZäöüÄÖÜß\s]+$/'],
                'email' => ['required', 'email', 'max:255', 'regex:/^[\w._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/'],
                'subject' => ['required', 'string', 'max:255'],
                'message' => ['required', 'string'],
            ], [
                'name.required' => 'Bitte gib deinen Namen ein.',
                'name.string' => 'Der Name muss aus Zeichen bestehen.',
                'name.max' => 'Der Name darf maximal 255 Zeichen lang sein.',
                'name.regex' => 'Der Name darf nur Buchstaben und Leerzeichen enthalten.',

                'email.required' => 'Bitte gib deine E-Mail-Adresse ein.',
                'email.email' => 'Bitte gib eine gültige E-Mail-Adresse ein.',
                'email.max' => 'Die E-Mail-Adresse darf maximal 255 Zeichen lang sein.',
                'email.regex' => 'Bitte gib eine gültige E-Mail-Adresse im Format "name@domain.com" ein.',

                'subject.required' => 'Bitte gib einen Betreff ein.',
                'subject.string' => 'Der Betreff muss aus Zeichen bestehen.',
                'subject.max' => 'Der Betreff darf maximal 255 Zeichen lang sein.',

                'message.required' => 'Bitte gib deine Nachricht ein.',
                'message.string' => 'Die Nachricht muss aus Zeichen bestehen.',
            ]);
        } catch (ValidationException $exception) {
            $this->dispatch('contact-send-failed');

            throw $exception;
        }

        try {
            Notification::route('mail', 'info@regulierungs-check.de')
                ->notify(new ContactFormSubmitted($contact['name'], $contact['email'], $contact['subject'], $contact['message']));
        } catch (Exception) {
            session()->flash('error', 'Deine Nachricht konnte nicht gesendet werden. Bitte versuche es erneut.');
            $this->dispatch('contact-send-failed');

            return;
        }

        $this->reset(['name', 'email', 'subject', 'message']);
        session()->flash('success', 'Vielen Dank für deine Nachricht! Wir haben sie erhalten und werden uns so schnell wie möglich bei dir melden.');
    }

    public function render()
    {
        return view('livewire.pages.contact')->layout('layouts.app');
    }
}
