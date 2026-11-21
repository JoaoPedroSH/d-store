<?php

namespace App\Http\Controllers\Painel;

use App\Http\Controllers\Controller;
use App\Http\Requests\SalvarCategoriaRequest;
use App\Http\Resources\CategoriaResource;
use App\Models\Categoria;
use App\Services\ImagemService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Inertia\Inertia;
use Inertia\Response;

class CategoriaController extends Controller
{
    public function __construct(private readonly ImagemService $imagens)
    {
    }

    public function index(Request $request): Response
    {
        $busca = $request->string('busca')->trim()->toString();

        return Inertia::render('Painel/Categorias/Index', [
            'categorias' => Categoria::query()
                ->with('pai:id,nome')
                ->withCount('produtos')
                ->when($busca !== '', fn ($query) => $query->where('nome', 'like', "%{$busca}%"))
                ->orderBy('nome')
                ->paginate(20)
                ->withQueryString()
                ->through(fn (Categoria $categoria) => (new CategoriaResource($categoria))->resolve()),
            'filtros' => ['busca' => $busca],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Painel/Categorias/Formulario', [
            'categoria' => null,
            'categorias_pai' => $this->categoriasPai(),
        ]);
    }

    public function store(SalvarCategoriaRequest $request): RedirectResponse
    {
        $dados = $request->validated();
        $imagem = $request->file('imagem');

        $dados = Arr::except($dados, ['imagem']);

        if ($imagem !== null) {
            $dados['imagem'] = $this->imagens->salvar($imagem, 'categorias');
        }

        Categoria::query()->create($dados);

        return redirect()
            ->route('painel.categorias.index')
            ->with('sucesso', 'Categoria cadastrada com sucesso.');
    }

    public function edit(Categoria $categoria): Response
    {
        return Inertia::render('Painel/Categorias/Formulario', [
            'categoria' => (new CategoriaResource($categoria->loadCount('produtos')))->resolve(),
            'categorias_pai' => $this->categoriasPai($categoria),
        ]);
    }

    public function update(SalvarCategoriaRequest $request, Categoria $categoria): RedirectResponse
    {
        $dados = $request->validated();
        $imagem = $request->file('imagem');

        $dados = Arr::except($dados, ['imagem']);

        if ($imagem !== null) {
            $this->imagens->remover($categoria->imagem);
            $dados['imagem'] = $this->imagens->salvar($imagem, 'categorias');
        }

        $categoria->fill($dados)->save();

        return redirect()
            ->route('painel.categorias.edit', $categoria)
            ->with('sucesso', 'Categoria atualizada com sucesso.');
    }

    public function destroy(Categoria $categoria): RedirectResponse
    {
        if ($categoria->filhos()->exists()) {
            return back()->with('erro', 'Remova ou mova as subcategorias antes de excluir esta categoria.');
        }

        if ($categoria->produtos()->exists()) {
            return back()->with('erro', 'Esta categoria possui produtos vinculados e não pode ser excluída.');
        }

        $this->imagens->remover($categoria->imagem);
        $categoria->delete();

        return redirect()
            ->route('painel.categorias.index')
            ->with('sucesso', 'Categoria excluída.');
    }

    /**
     * @return mixed
     */
    private function categoriasPai(?Categoria $categoriaAtual = null): mixed
    {
        return Categoria::query()
            ->raizes()
            ->when($categoriaAtual !== null, fn ($query) => $query->whereKeyNot($categoriaAtual->getKey()))
            ->orderBy('nome')
            ->get(['id', 'nome']);
    }
}
