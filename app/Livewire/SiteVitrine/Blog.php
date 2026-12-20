<?php

namespace App\Livewire\SiteVitrine;

use App\Exceptions\RegleMetier;
use App\Models\Salle;
use App\Models\VitrineArticle;
use App\Models\VitrineArticlePhoto;
use App\Services\Vitrine\PhotosVitrine;
use App\Services\Vitrine\RedacteurBlog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * 🌐 Site vitrine → Blog : articles (guides, mariages réels, actualités) en français, arabe et anglais.
 * Le français est obligatoire ; une langue sans titre ni texte n'est pas publiée. L'IA peut écrire un brouillon,
 * que l'équipe relit avant de publier. Un lien d'aperçu (7 jours) montre un brouillon sans le publier.
 */
class Blog extends Component
{
    use WithFileUploads;

    /** Premiers sujets conseillés : [type, titre fr, titre ar] */
    public const SUGGESTIONS = [
        ['guide', 'Organiser un mariage tunisien : le planning de A à Z', 'تنظيم عرس تونسي: البرنامج من الألف إلى الياء'],
        ['guide', 'Outiya, henna, harkous : comment organiser chaque soirée', 'العطية والحنة والحرقوس: كيف تنظمون كل سهرة'],
        ['guide', 'Choisir sa salle des fêtes selon le nombre d\'invités', 'كيف تختارون قاعة الأفراح حسب عدد المدعوين'],
        ['guide', '10 questions à poser avant de réserver sa salle de mariage', '10 أسئلة قبل حجز قاعة العرس'],
        ['guide', 'Mariage en été en Tunisie : nos conseils pour une fête réussie', 'عرس في الصيف في تونس: نصائحنا لحفلة ناجحة'],
    ];

    public const MAX_PHOTOS = 30;

    /** Article ouvert : son id, 0 = nouveau, null = aucun. */
    public ?int $edition = null;

    public array $form = [];

    /** Notes données à l'IA pour son brouillon (non enregistrées). */
    public string $notesIa = '';

    public $couverture = null;

    public array $photos = [];

    public function mount(): void
    {
        $this->authorize('vitrine');
    }

    public function nouveau(?int $suggestion = null): void
    {
        $this->resetValidation();
        $s = self::SUGGESTIONS[$suggestion ?? -1] ?? null;
        $this->edition = 0;
        $this->notesIa = '';
        $this->form = ['type' => $s[0] ?? 'guide', 'slug' => '', 'id_salle' => '', 'auteur' => '', 'publie' => false, 'publie_le' => now()->format('Y-m-d\TH:i')]
            + collect(Page::LANGUES)->keys()->flatMap(fn ($l) => ["titre_$l" => '', "resume_$l" => '', "contenu_$l" => ''])->all();
        if ($s) {
            [$this->form['titre_fr'], $this->form['titre_ar']] = [$s[1], $s[2]];
        }
    }

    public function modifier(int $id): void
    {
        $this->resetValidation();
        $a = VitrineArticle::findOrFail($id);
        $this->edition = $a->id;
        $this->notesIa = '';
        $this->form = collect($a->only(['type', 'slug', 'auteur', 'titre_fr', 'resume_fr', 'contenu_fr', 'titre_ar', 'resume_ar', 'contenu_ar', 'titre_en', 'resume_en', 'contenu_en']))
            ->map(fn ($v) => (string) $v)->all()
            + ['id_salle' => (string) ($a->id_salle ?? ''), 'publie' => $a->publie, 'publie_le' => ($a->publie_le ?? now())->format('Y-m-d\TH:i')];
    }

    public function fermer(): void
    {
        $this->reset('edition', 'form', 'notesIa', 'couverture', 'photos');
        $this->resetValidation();
    }

    public function enregistrer(): void
    {
        $this->authorize('vitrine');
        abort_if($this->edition === null, 404);
        $this->form['slug'] = Str::limit(Str::slug(trim((string) ($this->form['slug'] ?? '')) ?: (string) ($this->form['titre_fr'] ?? '')), 100, '');
        $regles = [
            'form.type' => ['required', Rule::in(array_keys(VitrineArticle::TYPES))],
            'form.slug' => ['required', 'max:120', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', Rule::unique('vitrine_articles', 'slug')->ignore($this->edition ?: null)],
            'form.id_salle' => ['nullable', 'integer', Rule::exists('salles', 'id')],
            'form.auteur' => ['nullable', 'string', 'max:100'],
            'form.publie' => ['boolean'],
            'form.publie_le' => ['nullable', 'date'],
            'form.titre_fr' => ['required', 'string', 'max:160'],
            'form.contenu_fr' => ['required', 'string', 'max:60000'],
        ];
        foreach (array_keys(Page::LANGUES) as $l) {
            $regles["form.titre_$l"] ??= ['nullable', 'string', 'max:160'];
            $regles["form.resume_$l"] = ['nullable', 'string', 'max:300'];
            $regles["form.contenu_$l"] ??= ['nullable', 'string', 'max:60000'];
        }
        $v = $this->validate($regles, [
            'form.slug.regex' => 'L\'adresse ne peut contenir que des lettres minuscules sans accent, des chiffres et des tirets.',
            'form.slug.unique' => 'Cette adresse est déjà prise par un autre article.',
        ], ['form.titre_fr' => 'titre en français', 'form.contenu_fr' => 'texte en français', 'form.slug' => 'adresse de la page', 'form.publie_le' => 'date de publication'])['form'];
        $v = array_map(fn ($x) => is_string($x) ? (trim($x) === '' ? null : trim($x)) : $x, $v);
        $v['publie'] = (bool) ($v['publie'] ?? false);
        $v['publie_le'] = $v['publie_le'] ? Carbon::parse($v['publie_le']) : ($v['publie'] ? now() : null);

        if ($this->edition === 0) {
            $a = VitrineArticle::create($v);
            $this->edition = $a->id;
            session()->flash('succes', 'Article créé. Ajoutez maintenant la photo de couverture.');
        } else {
            VitrineArticle::findOrFail($this->edition)->update($v);
            session()->flash('succes', 'Article enregistré.');
        }
        $this->form['slug'] = $v['slug'];
    }

    /** Brouillon écrit par l'IA dans les trois langues, à partir du titre (sujet) et des notes. Rien n'est enregistré. */
    public function brouillonIa(RedacteurBlog $redacteur): void
    {
        $this->authorize('vitrine');
        abort_if($this->edition === null, 404);
        $sujet = trim((string) ($this->form['titre_fr'] ?? ''));
        if ($sujet === '') {
            $this->addError('form.titre_fr', 'Écrivez d\'abord le sujet dans le titre en français.');

            return;
        }
        $this->validate(['notesIa' => ['nullable', 'string', 'max:4000']], [], ['notesIa' => 'notes']);
        @set_time_limit(300);
        try {
            $d = $redacteur->rediger((string) $this->form['type'], $sujet, trim($this->notesIa),
                $this->form['id_salle'] ? Salle::find($this->form['id_salle'])?->nom : null);
        } catch (\Throwable $e) {
            report($e);
            $this->addError('notesIa', $e instanceof \RuntimeException ? $e->getMessage() : 'L\'IA ne répond pas. Réessayez dans un instant.');

            return;
        }
        foreach (array_keys(Page::LANGUES) as $l) {
            foreach (['titre', 'resume', 'contenu'] as $champ) {
                $this->form[$champ.'_'.$l] = trim((string) ($d[$l][$champ] ?? ''));
            }
        }
        $this->form['titre_fr'] = $this->form['titre_fr'] ?: $sujet;
        session()->flash('succes', 'Brouillon écrit par l\'IA dans les trois langues : relisez-le, corrigez-le, puis enregistrez. Rien n\'est publié.');
    }

    public function updatedCouverture(PhotosVitrine $service): void
    {
        $this->authorize('vitrine');
        $a = $this->articleOuvert();
        $this->validate(['couverture' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:12288']], ['couverture.*' => 'Photo JPG, PNG ou WEBP de 12 Mo au plus.']);
        try {
            $ancien = $a->image;
            $a->update(['image' => $service->ecrire($this->couverture, 'blog_'.$a->id)]);
            $service->effacerFichier($ancien);
        } catch (RegleMetier $e) {
            $this->addError('couverture', $e->getMessage());
        } finally {
            $this->reset('couverture');
        }
    }

    public function updatedPhotos(PhotosVitrine $service): void
    {
        $this->authorize('vitrine');
        $a = $this->articleOuvert();
        $this->validate(['photos' => ['array', 'max:20'], 'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:12288']],
            ['photos.max' => 'Pas plus de 20 photos à la fois.', 'photos.*.*' => 'Photos JPG, PNG ou WEBP de 12 Mo au plus.']);
        try {
            foreach ($this->photos as $p) {
                if ($a->photos()->count() >= self::MAX_PHOTOS) {
                    throw new RegleMetier('Pas plus de '.self::MAX_PHOTOS.' photos par article.', 'photos');
                }
                $a->photos()->create(['fichier' => $service->ecrire($p, 'blog_'.$a->id), 'ordre' => (int) $a->photos()->max('ordre') + 1]);
            }
        } catch (RegleMetier $e) {
            $this->addError('photos', $e->getMessage());
        } finally {
            $this->reset('photos');
        }
    }

    public function supprimerPhoto(int $id, PhotosVitrine $service): void
    {
        $this->authorize('vitrine');
        $p = VitrineArticlePhoto::where('id_article', $this->articleOuvert()->id)->findOrFail($id);
        $service->effacerFichier($p->fichier);
        $p->delete();
    }

    public function retirerCouverture(PhotosVitrine $service): void
    {
        $this->authorize('vitrine');
        $a = $this->articleOuvert();
        $service->effacerFichier($a->image);
        $a->update(['image' => null]);
    }

    public function basculer(int $id): void
    {
        $this->authorize('vitrine');
        $a = VitrineArticle::findOrFail($id);
        $a->update(['publie' => ! $a->publie, 'publie_le' => $a->publie_le ?? now()]);
        if ($this->edition === $id) {
            $this->form['publie'] = $a->publie;
        }
    }

    public function supprimer(int $id, PhotosVitrine $service): void
    {
        $this->authorize('vitrine');
        $a = VitrineArticle::with('photos')->findOrFail($id);
        $service->effacerFichier($a->image);
        $a->photos->each(fn ($p) => $service->effacerFichier($p->fichier));
        $a->photos()->delete();
        $a->delete();
        if ($this->edition === $id) {
            $this->fermer();
        }
        session()->flash('succes', 'Article supprimé.');
    }

    private function articleOuvert(): VitrineArticle
    {
        abort_unless($this->edition, 404, 'Enregistrez d\'abord l\'article.');

        return VitrineArticle::findOrFail($this->edition);
    }

    public function render()
    {
        $articles = VitrineArticle::withCount('photos')->orderByDesc('publie_le')->orderByDesc('id')->get();
        $ouvert = $this->edition ? VitrineArticle::with('photos')->find($this->edition) : null;

        return view('livewire.site-vitrine.blog', [
            'articles' => $articles,
            'ouvert' => $ouvert,
            'apercu' => $ouvert && $ouvert->aLaLangue('fr') ? URL::temporarySignedRoute('vitrine.article', now()->addDays(7), ['langue' => 'fr', 'slug' => $ouvert->slug]) : null,
            'salles' => Salle::where('active', true)->orderBy('nom')->pluck('nom', 'id'),
            'suggestions' => collect(self::SUGGESTIONS)->reject(fn ($s) => $articles->contains('titre_fr', $s[1])),
            'ia' => RedacteurBlog::disponible(),
        ]);
    }
}
