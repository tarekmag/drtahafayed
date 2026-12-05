<?php

namespace Tests\Feature\Livewire\Backend;

use App\Livewire\Backend\ServiceForm;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ServiceFormTest extends TestCase
{
    use RefreshDatabase;

    public function test_both_titles_fill_the_slug_from_english(): void
    {
        Livewire::test(ServiceForm::class)
            ->set('title', ['ar' => 'علاج الركبة', 'en' => 'Knee Treatment'])
            ->assertSet('slug', 'knee-treatment');
    }
}
