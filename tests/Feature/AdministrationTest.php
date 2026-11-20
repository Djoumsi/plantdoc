<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\TypeArticle;
use App\Models\Article;
use App\Models\Diagnostic;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreeReferentiel;
use Tests\TestCase;

class AdministrationTest extends TestCase
{
    use CreeReferentiel, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->creerReferentiel();
    }

    public function test_visiteurs_et_agriculteurs_n_accedent_pas_a_l_admin(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        $this->actingAs($this->compte())->get('/admin')->assertForbidden();
        $this->actingAs($this->compte(Role::EXPERT))->get('/admin/users')->assertForbidden();
    }

    public function test_pages_admin_accessibles_a_l_administrateur(): void
    {
        $this->actingAs($this->compte(Role::ADMIN));
        foreach (['/admin', '/admin/diagnostics', '/admin/maladies', '/admin/articles', '/admin/articles/create', '/admin/users', '/admin/export/csv'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_un_expert_valide_un_diagnostic(): void
    {
        $this->simulerIA(['confiance' => 40]);
        $this->post('/diagnostic', ['photo' => $this->photo()]);
        $diagnostic = Diagnostic::sole();
        $this->assertSame('a_verifier', $diagnostic->statut_validation);

        $expert = $this->compte(Role::EXPERT);
        $this->actingAs($expert)->get('/diagnostic/'.$diagnostic->id)->assertOk()->assertSee('Validation expert');
        $this->actingAs($expert)->post("/admin/diagnostic/{$diagnostic->id}/validate", ['statut' => 'valide', 'commentaire' => 'Confirmé'])
            ->assertRedirect();

        $diagnostic->refresh();
        $this->assertSame('valide', $diagnostic->statut_validation);
        $this->assertSame($expert->id, $diagnostic->validateur_id);
    }

    public function test_publication_d_une_astuce_ciblee(): void
    {
        $admin = $this->compte(Role::ADMIN);
        $this->actingAs($admin)->post('/admin/articles', [
            'titre' => 'Paillez vos tomates', 'contenu' => 'Le paillage limite les éclaboussures.', 'type' => 'ASTUCE_DU_JOUR',
            'publie' => '1', 'regions' => [$this->region->id], 'temp_min' => 15, 'temp_max' => 30,
        ])->assertRedirect('/admin/articles');

        $article = Article::sole();
        $this->assertSame(TypeArticle::ASTUCE_DU_JOUR, $article->type);
        $this->assertTrue($article->publie);
        $this->assertTrue(Article::getAstuceDuJour($this->region, 22)?->is($article));
        $this->assertNull(Article::getAstuceDuJour($this->region, 38), 'Hors plage de température');
    }

    public function test_un_admin_ne_peut_pas_se_retrograder_lui_meme(): void
    {
        $admin = $this->compte(Role::ADMIN);
        $this->actingAs($admin)->post("/admin/users/{$admin->id}/role", ['role' => 'AGRICULTEUR'])->assertStatus(422);
        $this->assertSame(Role::ADMIN, $admin->fresh()->role);
    }

    public function test_un_compte_suspendu_ne_peut_plus_se_connecter(): void
    {
        $agriculteur = $this->compte(attributs: ['email' => 'suspendu@exemple.cm']);
        $this->actingAs($this->compte(Role::ADMIN))->post("/admin/users/{$agriculteur->id}/status")->assertRedirect();
        $this->assertFalse($agriculteur->fresh()->actif);

        auth()->logout();
        $this->post('/login', ['email' => 'suspendu@exemple.cm', 'password' => 'motdepasse123'])->assertSessionHas('error');
        $this->assertGuest();
    }

    public function test_un_mot_de_passe_ne_peut_pas_etre_change_sans_compte(): void
    {
        $this->post('/profile/password', ['current_password' => 'x', 'password' => 'nouveau123', 'password_confirmation' => 'nouveau123'])
            ->assertForbidden();
        $this->assertSame(0, Utilisateur::count());
    }
}
