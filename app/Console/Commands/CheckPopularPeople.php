<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Person;
use App\Mail\PopularPersonMail;
use Illuminate\Support\Facades\Mail;

class CheckPopularPeople extends Command
{
    protected $signature = 'people:check-popular';
    protected $description = 'Send email to admin if a person has >50 likes';

    public function handle()
    {
        $popular = Person::withCount(['likes as likes_count' => function ($q) {
            $q->where('is_like', true);
        }])->where('likes_count', '>', 50)->get();
        //->having('likes_count', '>', 50)->get();

        if ($popular->isEmpty()) {
            $this->info("No popular people found.");
            return Command::SUCCESS;
        }

        foreach ($popular as $person) {
            Mail::to(config('mail.admin_address', env('MAIL_ADMIN', 'admin@example.com')))
                ->send(new PopularPersonMail($person));
            $this->info("Emailed admin for person {$person->id}");
        }

        $this->info("Emails sent to admin for popular people.");
        return Command::SUCCESS;
    }
}
