<?php

use App\Http\Controllers\AutenticacaoController;
use App\Http\Controllers\Loja\CatalogoController;
use App\Http\Controllers\Loja\InicioController;
use App\Http\Controllers\Loja\ProdutoController as ProdutoLojaController;
use App\Http\Controllers\Painel\BannerController;
use App\Http\Controllers\Painel\CategoriaController;
use App\Http\Controllers\Painel\ClienteController;
use App\Http\Controllers\Painel\CompraController;
use App\Http\Controllers\Painel\ConfiguracaoController;
use App\Http\Controllers\Painel\ConsignacaoController;
use App\Http\Controllers\Painel\FinanceiroController;
use App\Http\Controllers\Painel\FornecedorController;
use App\Http\Controllers\Painel\NegociacaoController;
use App\Http\Controllers\Painel\PainelController;
use App\Http\Controllers\Painel\ProdutoController;
use App\Http\Controllers\Painel\RelatorioController;
use App\Http\Controllers\Painel\RepasseController;
use App\Http\Controllers\Painel\VendaController;
use Illuminate\Support\Facades\Route;

Route::get('/', InicioController::class)->name('loja.inicio');
Route::get('/catalogo', CatalogoController::class)->name('loja.catalogo');
Route::get('/produto/{slug}', ProdutoLojaController::class)->name('loja.produto');

Route::middleware('guest')->group(function (): void {
    Route::get('/entrar', [AutenticacaoController::class, 'create'])->name('login');
    Route::post('/entrar', [AutenticacaoController::class, 'store'])->name('login.store');
});

Route::post('/sair', [AutenticacaoController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::prefix('painel')
    ->name('painel.')
    ->middleware(['auth', 'admin'])
    ->group(function (): void {
        Route::get('/', PainelController::class)->name('dashboard');

        Route::get('produtos', [ProdutoController::class, 'index'])->name('produtos.index');
        Route::get('produtos/criar', [ProdutoController::class, 'create'])->name('produtos.create');
        Route::post('produtos', [ProdutoController::class, 'store'])->name('produtos.store');
        Route::get('produtos/{produto}/editar', [ProdutoController::class, 'edit'])->name('produtos.edit');
        Route::put('produtos/{produto}', [ProdutoController::class, 'update'])->name('produtos.update');
        Route::patch('produtos/{produto}/publicacao', [ProdutoController::class, 'publicacao'])->name('produtos.publicacao');
        Route::delete('produtos/{produto}', [ProdutoController::class, 'destroy'])->name('produtos.destroy');

        Route::get('categorias', [CategoriaController::class, 'index'])->name('categorias.index');
        Route::get('categorias/criar', [CategoriaController::class, 'create'])->name('categorias.create');
        Route::post('categorias', [CategoriaController::class, 'store'])->name('categorias.store');
        Route::get('categorias/{categoria}/editar', [CategoriaController::class, 'edit'])->name('categorias.edit');
        Route::put('categorias/{categoria}', [CategoriaController::class, 'update'])->name('categorias.update');
        Route::delete('categorias/{categoria}', [CategoriaController::class, 'destroy'])->name('categorias.destroy');

        Route::get('banners', [BannerController::class, 'index'])->name('banners.index');
        Route::get('banners/criar', [BannerController::class, 'create'])->name('banners.create');
        Route::post('banners', [BannerController::class, 'store'])->name('banners.store');
        Route::get('banners/{banner}/editar', [BannerController::class, 'edit'])->name('banners.edit');
        Route::put('banners/{banner}', [BannerController::class, 'update'])->name('banners.update');
        Route::delete('banners/{banner}', [BannerController::class, 'destroy'])->name('banners.destroy');

        Route::get('clientes', [ClienteController::class, 'index'])->name('clientes.index');
        Route::get('clientes/criar', [ClienteController::class, 'create'])->name('clientes.create');
        Route::post('clientes', [ClienteController::class, 'store'])->name('clientes.store');
        Route::get('clientes/{cliente}', [ClienteController::class, 'show'])->name('clientes.show');
        Route::get('clientes/{cliente}/editar', [ClienteController::class, 'edit'])->name('clientes.edit');
        Route::put('clientes/{cliente}', [ClienteController::class, 'update'])->name('clientes.update');
        Route::patch('clientes/{cliente}/situacao', [ClienteController::class, 'situacao'])->name('clientes.situacao');
        Route::delete('clientes/{cliente}', [ClienteController::class, 'destroy'])->name('clientes.destroy');

        Route::get('fornecedores', [FornecedorController::class, 'index'])->name('fornecedores.index');
        Route::get('fornecedores/criar', [FornecedorController::class, 'create'])->name('fornecedores.create');
        Route::post('fornecedores', [FornecedorController::class, 'store'])->name('fornecedores.store');
        Route::get('fornecedores/{fornecedor}/editar', [FornecedorController::class, 'edit'])->name('fornecedores.edit');
        Route::put('fornecedores/{fornecedor}', [FornecedorController::class, 'update'])->name('fornecedores.update');
        Route::patch('fornecedores/{fornecedor}/situacao', [FornecedorController::class, 'situacao'])->name('fornecedores.situacao');
        Route::delete('fornecedores/{fornecedor}', [FornecedorController::class, 'destroy'])->name('fornecedores.destroy');

        Route::get('negociacoes', [NegociacaoController::class, 'index'])->name('negociacoes.index');
        Route::get('negociacoes/criar', [NegociacaoController::class, 'create'])->name('negociacoes.create');
        Route::post('negociacoes', [NegociacaoController::class, 'store'])->name('negociacoes.store');
        Route::get('negociacoes/{negociacao}/editar', [NegociacaoController::class, 'edit'])->name('negociacoes.edit');
        Route::put('negociacoes/{negociacao}', [NegociacaoController::class, 'update'])->name('negociacoes.update');
        Route::patch('negociacoes/{negociacao}/status', [NegociacaoController::class, 'alterarStatus'])->name('negociacoes.status');

        Route::get('vendas', [VendaController::class, 'index'])->name('vendas.index');
        Route::get('vendas/criar', [VendaController::class, 'create'])->name('vendas.create');
        Route::post('vendas', [VendaController::class, 'store'])->name('vendas.store');
        Route::get('vendas/{venda}', [VendaController::class, 'show'])->name('vendas.show');

        Route::get('compras', [CompraController::class, 'index'])->name('compras.index');
        Route::get('compras/criar', [CompraController::class, 'create'])->name('compras.create');
        Route::post('compras', [CompraController::class, 'store'])->name('compras.store');
        Route::get('compras/{compra}', [CompraController::class, 'show'])->name('compras.show');
        Route::post('compras/{compra}/pagamento', [CompraController::class, 'pagamento'])->name('compras.pagamento');

        Route::get('consignacoes', [ConsignacaoController::class, 'index'])->name('consignacoes.index');
        Route::get('consignacoes/criar', [ConsignacaoController::class, 'create'])->name('consignacoes.create');
        Route::post('consignacoes', [ConsignacaoController::class, 'store'])->name('consignacoes.store');
        Route::get('consignacoes/{consignacao}', [ConsignacaoController::class, 'show'])->name('consignacoes.show');
        Route::post('consignacoes/{consignacao}/devolucao', [ConsignacaoController::class, 'devolucao'])->name('consignacoes.devolucao');

        Route::get('repasses', [RepasseController::class, 'index'])->name('repasses.index');
        Route::post('repasses/{venda}/pagar', [RepasseController::class, 'pagar'])->name('repasses.pagar');
        Route::post('repasses/{venda}/estornar', [RepasseController::class, 'estornar'])->name('repasses.estornar');

        Route::get('financeiro', FinanceiroController::class)->name('financeiro.index');

        Route::get('relatorios', [RelatorioController::class, 'index'])->name('relatorios.index');
        Route::get('relatorios/exportar', [RelatorioController::class, 'exportar'])->name('relatorios.exportar');

        Route::get('configuracoes', [ConfiguracaoController::class, 'index'])->name('configuracoes.index');
        Route::put('configuracoes', [ConfiguracaoController::class, 'update'])->name('configuracoes.update');
        Route::post('configuracoes/restaurar', [ConfiguracaoController::class, 'restaurar'])->name('configuracoes.restaurar');
    });
