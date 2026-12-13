<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;
use ZipArchive;

/**
 * Guide d'utilisation administrateur : téléchargement PDF paginé et Word (.docx).
 */
class GuideTelechargementTest extends TestCase
{
    use DatabaseTransactions;

    public function test_pdf_pagine_telechargeable(): void
    {
        $this->artisan('migrate');
        $admin = User::factory()->create(['role' => 'admin']);

        $r = $this->actingAs($admin)->get('/guide/admin/pdf');
        $r->assertOk();
        $this->assertSame('application/pdf', $r->headers->get('Content-Type'));
        $contenu = $r->getContent();
        $this->assertStringStartsWith('%PDF', $contenu);
        $this->assertGreaterThan(8, preg_match_all('#/Type\s*/Page[^s]#', $contenu));
    }

    public function test_word_docx_valide(): void
    {
        $this->artisan('migrate');
        $admin = User::factory()->create(['role' => 'admin']);

        $r = $this->actingAs($admin)->get('/guide/admin/word');
        $r->assertOk();
        $fichier = $r->baseResponse->getFile()->getPathname();
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($fichier) === true);
        $doc = $zip->getFromName('word/document.xml');
        $zip->close();
        $xml = new \DOMDocument();
        $this->assertTrue($xml->loadXML($doc));
        $this->assertStringContainsString('Importer et exporter des données', $doc);
        $this->assertStringContainsString('N° plan analytique', $doc);
    }

    public function test_page_guide_affiche_sommaire_et_liens(): void
    {
        $this->artisan('migrate');
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get('/guide/admin')
            ->assertOk()
            ->assertSee('Télécharger en PDF')
            ->assertSee('/guide/admin/word', false)
            ->assertSee('Comptabilité analytique');
    }

    public function test_comptable_refuse(): void
    {
        $this->artisan('migrate');
        $user = User::factory()->create(['role' => 'comptable']);

        $this->actingAs($user)->get('/guide/admin/pdf')->assertForbidden();
    }
}
