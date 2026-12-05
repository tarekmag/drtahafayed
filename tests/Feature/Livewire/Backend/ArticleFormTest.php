<?php

namespace Tests\Feature\Livewire\Backend;

use App\Livewire\Backend\ArticleForm;
use App\Models\Article;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ArticleFormTest extends TestCase
{
    use RefreshDatabase;

    public function test_english_title_fills_an_empty_slug(): void
    {
        Livewire::test(ArticleForm::class)
            ->set('title.en', 'Knee Pain Guide')
            ->assertSet('slug', 'knee-pain-guide');
    }

    public function test_both_titles_fill_the_slug_from_english(): void
    {
        Livewire::test(ArticleForm::class)
            ->set('title', ['ar' => 'ألم الركبة', 'en' => 'Knee Pain Guide'])
            ->assertSet('slug', 'knee-pain-guide')
            ->assertSet('title.ar', 'ألم الركبة');
    }

    public function test_arabic_title_leaves_the_slug_empty(): void
    {
        Livewire::test(ArticleForm::class)
            ->set('title.ar', 'ألم الركبة')
            ->assertSet('slug', '');
    }

    public function test_existing_slug_stays_when_both_titles_change(): void
    {
        Livewire::test(ArticleForm::class)
            ->set('slug', 'custom-slug')
            ->set('title', ['ar' => 'ألم الركبة', 'en' => 'Knee Pain Guide'])
            ->assertSet('slug', 'custom-slug');
    }

    public function test_save_creates_an_article_from_both_titles(): void
    {
        Livewire::test(ArticleForm::class)
            ->set('title', ['ar' => 'ألم الركبة', 'en' => 'Knee Pain Guide'])
            ->set('category', ['ar' => 'عام', 'en' => 'General'])
            ->set('excerpt', ['ar' => 'ملخص قصير', 'en' => 'A short summary'])
            ->set('body', ['ar' => '<p>نص</p>', 'en' => '<p>Body</p>'])
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('backend.articles.edit', Article::query()->first()));

        $this->assertDatabaseHas('articles', [
            'slug' => 'knee-pain-guide',
        ]);
    }
}
