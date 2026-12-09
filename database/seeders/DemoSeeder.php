<?php

namespace Database\Seeders;

use App\Models\Place;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }

        $donor = User::firstOrCreate(['email' => 'demo@helpie.example'], [
            'name' => 'Nadia Putri', 'password' => 'helpie123', 'email_verified_at' => now(),
        ]);

        $listings = [
            ['Sunrise Children’s Home', 'Children’s home', '31', '31.73', 'Kebon Jeruk', -6.1937, 106.7728, 'Rice, toiletries, and school bags', 'Our home is collecting daily essentials and sturdy school bags for the children who live here.', ['community-home', 'demo-home-room', 'demo-school-supplies', 'demo-care-supplies', 'demo-family-kitchen'], true],
            ['Little Steps Learning Room', 'Learning center', '31', '31.71', 'Menteng', -6.1969, 106.8435, 'Books, stationery, and art supplies', 'Our after-school reading room needs books and basic art materials for the next term.', ['learning-room', 'demo-classroom', 'demo-school-supplies'], true],
            ['The Neighborhood Pantry', 'Community pantry', '36', '36.03', 'Gading Serpong', -6.2432, 106.6274, 'Rice, cooking oil, and canned food', 'Help us refill the pantry with groceries that families can bring home for the week.', ['pantry', 'demo-pantry-room', 'demo-family-kitchen'], false],
            ['Alam Sutera Care Corner', 'Community pantry', '36', '36.74', 'Alam Sutera', -6.2266, 106.6501, 'Shelf-stable groceries', 'We put together monthly grocery packs and welcome donations of shelf-stable food.', 'hero', false],
            ['Kelapa Gading Family Circle', 'Individual', '31', '31.72', 'Kelapa Gading', -6.1580, 106.9086, 'Children’s books and notebooks', 'Our family is collecting used children’s books and unused notebooks for a neighborhood book exchange.', 'learning-room', false],
            ['Cempaka Community Room', 'Learning center', '32', '32.73', 'Bandung', -6.9175, 107.6191, 'Folding chairs and whiteboards', 'We are preparing a room for weekend tutoring and welcome secondhand chairs and whiteboards.', 'community-home', false],
            ['Kampung Pagi Family Kitchen', 'Individual', '31', '31.75', 'Duren Sawit', -6.2269, 106.9145, 'Rice, eggs, and cooking oil for one week', 'I am caring for two children while looking for work after my shifts were cut. A week of groceries would help cover meals until my next paid shift.', 'demo-family-kitchen', false],
            ['Bridge Street Learning School', 'School', '36', '36.71', 'Cipondoh', -6.1766, 106.6866, 'Classroom rent, notebooks, and secondhand desks', 'A sponsor ended its support for our community school. We need help covering next month’s classroom rent so 28 pupils can stay in class.', ['demo-classroom', 'demo-school-supplies'], true],
            ['Shade Tree Children’s Home', 'Children’s home', '31', '31.74', 'Pasar Minggu', -6.2874, 106.8425, 'Single mattresses, sheets, and bath towels', 'Our children’s home needs to replace worn mattresses and bedding in its shared sleeping room. Clean single sheets and usable mattresses are welcome.', ['demo-home-room', 'demo-care-supplies'], false],
            ['Poris Family Grocery Support', 'Individual', '36', '36.71', 'Poris Plawad', -6.1699, 106.6806, 'Two weeks of rice, dried beans, and fresh vegetables', 'Our household is between jobs and our grocery budget has run out. Basic ingredients would help us cook meals at home while we look for regular work.', 'demo-family-kitchen', true],
            ['Kapuk Shared Pantry', 'Community pantry', '31', '31.73', 'Cengkareng', -6.1377, 106.7375, 'Rice, cooking oil, and canned fish for 20 grocery packs', 'Our volunteers assemble food packs for households whose income depends on daily work. The pantry has enough for this week and needs supplies for its next distribution.', 'demo-pantry-room', false],
            ['Serpong Back-to-School Circle', 'Learning center', '36', '36.74', 'Rawa Buntu', -6.3144, 106.6754, 'School bags, pencils, and exercise books', 'Families at our tutoring group are sharing worn supplies between siblings. We are putting together 15 kits before the new school term starts.', 'demo-school-supplies', false],
            ['Harbor Steps Meal Table', 'Community pantry', '31', '31.72', 'Cilincing', -6.1135, 106.9492, 'Rice, tofu, vegetables, and cooking oil', 'We cook twice a week for older neighbors and local families with irregular work. Staples and fresh ingredients would keep the next four meals going.', ['demo-pantry-room', 'demo-family-kitchen'], false],
            ['Cisauk House of Care', 'Children’s home', '36', '36.03', 'Cisauk', -6.3231, 106.6431, 'Soap, toothpaste, laundry detergent, and towels', 'Eighteen children share a small laundry room and two bathrooms. The home needs enough hygiene supplies and detergent for the coming month.', 'demo-care-supplies', true],
            ['Matraman School Corner', 'School', '31', '31.75', 'Matraman', -6.2042, 106.8624, 'Board markers, chair repairs, and a printer refill', 'Our low-cost learning program moved into a smaller classroom after its funding was reduced. We need basic supplies and repairs for 16 chairs to finish the term.', 'demo-classroom', false],
            ['Pamulang Household Food Support', 'Individual', '36', '36.74', 'Pamulang', -6.3442, 106.7367, 'Rice, eggs, cooking oil, and vegetables', 'I am a caregiver between paid jobs and have enough food for only a few more days. A small grocery donation would help me cook for our three-person household this week.', 'demo-family-kitchen', false],
            ['Kosambi After-School Room', 'Learning center', '36', '36.03', 'Kosambi', -6.0471, 106.7074, 'Reading books, floor mats, and safe extension cords', 'Our after-school sessions moved to a borrowed room after rent became too expensive. We need basic supplies to keep the sessions free for local students.', ['demo-home-room', 'learning-room'], false],
            ['Pondok Labu Food Shelf', 'Community pantry', '31', '31.74', 'Pondok Labu', -6.3089, 106.7949, 'Shelf-stable milk, rice, and canned fish', 'We are short of staple foods for residents who missed paid work this month. Our team gathers ingredients that can be stored safely and shared through scheduled pickups.', 'pantry', false],
            ['Cimahi Homework House', 'Learning center', '32', '32.77', 'Cimahi Tengah', -6.8841, 107.5425, 'Exercise books, pencils, and a whiteboard', 'A volunteer-run homework group has outgrown its borrowed supplies. Ten students currently share one set of writing materials for afternoon sessions.', 'demo-school-supplies', false],
            ['Bantul Open Classroom', 'School', '34', '34.02', 'Banguntapan', -7.8274, 110.4085, 'Secondhand desks, books, and classroom lighting', 'Our small school needs to reopen a borrowed classroom after a funding cut. Working lamps and usable desks would give pupils a place to finish the term.', 'demo-classroom', true],
            ['Tembalang Family Pantry', 'Community pantry', '33', '33.74', 'Tembalang', -7.0527, 110.4438, 'Rice, tempeh, dried noodles, and cooking oil', 'Neighbors pack a weekly meal bag for families relying on inconsistent wages. Our grocery shelf needs restocking before the weekend pickup.', ['demo-pantry-room', 'demo-family-kitchen'], false],
            ['Wonokromo Children’s Home', 'Children’s home', '35', '35.78', 'Wonokromo', -7.3029, 112.7395, 'Bedding, school uniforms, and bathroom supplies', 'Our children’s home has several children starting a new school term. We are collecting clean bedding and uniforms alongside basic bathroom supplies.', ['demo-home-room', 'demo-care-supplies'], false],
        ];

        $approvedAt = now();
        foreach ($listings as $index => $listing) {
            [$name, $category, $province, $city, $area, $lat, $lng, $needs, $description, $image, $money] = $listing;
            $number = $index + 1;
            $email = $index === 0 ? 'place@helpie.example' : "place{$number}@helpie.example";
            $owner = User::firstOrCreate(['email' => $email], [
                'name' => $name.' Team', 'password' => 'helpie123', 'email_verified_at' => now(),
            ]);

            $place = $this->place($owner, [
                'name' => $name, 'category' => $category, 'phone' => '0000000000',
                'province' => $province, 'city' => $city, 'area' => $area, 'address' => $area,
                'latitude' => $lat, 'longitude' => $lng, 'needs' => $needs, 'description' => $description,
                'accepts_money' => $money,
            ], (array) $image, $approvedAt);
            $approvedAt = ($place->approved_at ?? $approvedAt)->copy()->subMinute();

            if ($place->demo && $index < 3) {
                $chat = $place->startConversation($donor);
                if ($chat->wasRecentlyCreated) {
                    $chat->messages()->create([
                        'user_id' => $owner->id,
                        'body' => ['We’re collecting school bags this week.', 'Thanks for offering to help with books!', 'You can drop off groceries on Saturday.'][$index],
                    ]);
                    $chat->updated_at = now()->subMinutes($index);
                    $chat->save();

                    if ($index === 0) {
                        $chat->appointments()->create([
                            'user_id' => $donor->id, 'title' => 'Drop off school supplies',
                            'location' => 'Kebon Jeruk', 'starts_at' => now()->addDay()->setTime(10, 30),
                            'notes' => 'Bring notebooks and a small box of pencils.',
                        ]);
                    }
                }
            }
        }

        $applicant = User::firstOrCreate(['email' => 'applicant@helpie.example'], [
            'name' => 'Dara Anwar', 'password' => 'helpie123', 'email_verified_at' => now(),
        ]);
        $this->place($applicant, [
            'name' => 'Taman Baca Sore', 'category' => 'Learning center', 'phone' => '0000000000',
            'province' => '36', 'city' => '36.74', 'area' => 'Pondok Aren', 'address' => 'Pondok Aren',
            'latitude' => -6.2689, 'longitude' => 106.7049, 'needs' => 'Picture books and reading mats',
            'description' => 'Our volunteer team is setting up a free afternoon reading room for local families.',
            'accepts_money' => false,
        ], ['learning-room']);
    }

    private function place(User $owner, array $data, array $images, ?CarbonInterface $approvedAt = null): Place
    {
        $place = $owner->place()->first() ?? new Place($data);
        if ($place->exists && ! $place->demo) {
            return $place;
        }

        if (! $place->exists) {
            $place->demo = true;
            if ($approvedAt) {
                $place->status = 'approved';
                $place->approved_at = $approvedAt;
            }
            $owner->place()->save($place);
        }

        $disk = Storage::disk('local');
        $existingPhotos = $place->photos()->pluck('path');
        foreach ($images as $image) {
            $path = 'demo/'.$image.'.webp';
            $exists = $existingPhotos->contains($path);
            if (! $exists && $existingPhotos->count() >= Place::MAX_PHOTOS) {
                continue;
            }

            if (! $disk->exists($path) && ! $disk->put($path, file_get_contents(public_path('media/'.$image.'.webp')))) {
                throw new \RuntimeException('Could not save '.$path);
            }

            if (! $exists) {
                $place->photos()->create(['path' => $path]);
                $existingPhotos->push($path);
            }
        }

        if ($place->accepts_money && ! $place->qr) {
            $path = 'demo/qr.png';
            if (! $disk->exists($path) && ! $disk->put($path, file_get_contents(database_path('demo-media/demo-qr.png')))) {
                throw new \RuntimeException('Could not save the example QR image.');
            }

            $place->qr = $path;
            $place->save();
        }

        return $place;
    }
}
