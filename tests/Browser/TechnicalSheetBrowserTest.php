<?php

use App\Enums\MaterialUnit;
use App\Enums\TechnicalMaterialRole;
use App\Enums\TechnicalSheetStatus;
use App\Enums\UserRole;
use App\Models\Material;
use App\Models\MaterialPrice;
use App\Models\Product;
use App\Models\TechnicalSheet;
use App\Models\TechnicalSheetCost;
use App\Models\TechnicalSheetMaterial;
use App\Models\User;
use App\Models\WashType;

it('lets modeling prepare a revision and send it for review', function (int $width) {
    $product = Product::factory()->create(['name' => 'Calça reta com reforço na costura lateral']);
    Material::factory()->create(['name' => 'Sarja crua', 'code' => 'INS-999999']);
    $this->actingAs(User::factory()->create(['role' => UserRole::Modeling]));

    visit(route('technical-sheets.index', [], false))
        ->resize($width, 900)
        ->click('Ver fichas')
        ->click('Criar ficha técnica')
        ->assertSee('Revisão 1')
        ->click('Editar dados técnicos')
        ->fill('#sheet-instructions', 'Reforçar a costura lateral.')
        ->click('Adicionar insumo')
        ->click('#technical-material-0')
        ->click('[role="option"]:has-text("Sarja crua")')
        ->fill('#technical-quantity-0', '1,25')
        ->screenshot(filename: "ficha-editor-{$width}")
        ->click('Salvar dados técnicos')
        ->assertMissing('[data-slot="drawer-content"]')
        ->assertSee('Reforçar a costura lateral.')
        ->assertSee('Sarja crua')
        ->click('Enviar para revisão')
        ->click('[data-slot="drawer-content"] button[type="submit"]')
        ->assertMissing('[data-slot="drawer-content"]')
        ->assertSee('Em revisão')
        ->assertDontSee('Editar custos')
        ->assertScript('document.documentElement.scrollWidth <= window.innerWidth')
        ->assertNoJavaScriptErrors()
        ->screenshot(filename: "ficha-em-revisao-{$width}");

    expect(TechnicalSheet::query()->where('product_id', $product->id)->sole()->materials()->sole()->quantity)
        ->toBe('1.250');
})->with([390, 768, 1366]);

it('lets an administrator record a sale price and approve the revision', function (int $width) {
    $this->actingAs(User::factory()->admin()->create(['name' => 'Equipe de Modelagem']));
    $material = Material::factory()->create(['name' => 'Denim índigo 11 oz']);
    MaterialPrice::factory()->create(['material_id' => $material->id, 'unit_price' => '12.5000']);
    $product = Product::factory()->create([
        'name' => 'Calça reta cintura alta',
        'code' => 'CJ-002451',
        'model' => '2451',
        'wash_type_id' => WashType::factory()->create(['name' => 'Índigo médio'])->id,
    ]);
    $product->copyMedia(public_path('images/products/calca-reta.png'))->toMediaCollection(Product::MEDIA_COLLECTION);
    $sheet = TechnicalSheet::factory()->create([
        'status' => TechnicalSheetStatus::InReview,
        'product_id' => $product->id,
        'instructions' => "Reforçar a costura lateral com pesponto duplo e conferir a altura do cós.\n\nPosicionar a etiqueta no centro do cós traseiro antes de liberar o lote.",
    ]);
    TechnicalSheetMaterial::factory()->create([
        'technical_sheet_id' => $sheet->id, 'material_id' => $material->id,
        'role' => TechnicalMaterialRole::FabricOption, 'quantity' => '1.500', 'material_name' => $material->name,
        'sale_price' => '39.00',
    ]);
    $zipper = Material::factory()->create(['name' => 'Zíper metálico 15 cm', 'unit' => MaterialUnit::Unit]);
    MaterialPrice::factory()->create(['material_id' => $zipper->id, 'unit_price' => '1.4000']);
    TechnicalSheetMaterial::factory()->create([
        'technical_sheet_id' => $sheet->id, 'material_id' => $zipper->id,
        'unit' => MaterialUnit::Unit, 'quantity' => '1.000', 'material_name' => $zipper->name, 'sort_order' => 1,
    ]);
    TechnicalSheetCost::factory()->create(['technical_sheet_id' => $sheet->id]);

    $revisionMenu = 'button[aria-label="Ações da revisão"]';

    visit(route('technical-sheets.show', $sheet, false))
        ->resize($width, 900)
        ->assertScript("document.querySelector('img[alt^=\"Calça reta cintura alta\"]')?.naturalWidth > 0")
        ->screenshot(filename: "ficha-comparacao-{$width}")
        ->click('Editar custos')
        ->type('#sheet-sale-0', '4000')
        ->screenshot(fullPage: false, filename: "ficha-custos-{$width}")
        ->click('Salvar custos')
        ->assertMissing('[data-slot="drawer-content"]')
        ->assertSee('Custo total')
        ->keys($revisionMenu, 'Enter')
        ->keys('[role="menuitem"]:has-text("Devolver ao rascunho")', 'Enter')
        ->assertPresent('#return-reason')
        ->click('Cancelar')
        ->assertMissing('[data-slot="drawer-content"]')
        ->assertScript("document.activeElement?.getAttribute('aria-label') === 'Ações da revisão'")
        ->click('Aprovar revisão')
        ->click('[data-slot="drawer-content"] button[type="submit"]')
        ->assertMissing('[data-slot="drawer-content"]')
        ->assertSee('Aprovada')
        ->assertScript('document.documentElement.scrollWidth <= window.innerWidth')
        ->assertNoJavaScriptErrors()
        ->screenshot(filename: "ficha-aprovada-{$width}");

    expect($sheet->fresh()->status)->toBe(TechnicalSheetStatus::Approved)
        ->and($sheet->materials()->where('material_id', $material->id)->sole()->sale_price)->toBe('40.00');
})->with([390, 768, 1366]);

it('prints the selected sheet with only the data allowed in that mode', function (bool $admin, int $width) {
    $this->actingAs($admin
        ? User::factory()->admin()->create()
        : User::factory()->create(['role' => UserRole::Modeling]));
    $sheet = TechnicalSheet::factory()->create(['instructions' => 'Ajustar a barra.']);
    $material = Material::factory()->create(['name' => 'Sarja especial']);
    MaterialPrice::factory()->create(['material_id' => $material->id, 'unit_price' => '12.5000']);
    TechnicalSheetMaterial::factory()->create([
        'technical_sheet_id' => $sheet->id,
        'material_id' => $material->id,
        'role' => TechnicalMaterialRole::FabricOption,
        'material_name' => 'Sarja especial',
        'sale_price' => '40.00',
    ]);

    $page = visit(route('technical-sheets.show', $sheet, false))->resize($width, 900);
    $page->script(<<<'JS'
        () => {
            window.printCount = 0;
            window.waitForPrint = (count) => {
                if (window.printCount === count) return true;

                return new Promise((resolve) => {
                    const timeout = AbortSignal.timeout(3000);
                    timeout.addEventListener('abort', () => resolve(false), { once: true });
                    window.addEventListener('afterprint', () => resolve(window.printCount === count), { once: true, signal: timeout });
                });
            };
            window.print = () => {
                const sheet = document.querySelector('.technical-sheet-print');
                window.printedSheet = sheet.textContent;
                window.printedControls = sheet.querySelectorAll('button, input, select, textarea').length;
                window.printCount += 1;
                window.dispatchEvent(new Event('afterprint'));
            };
        }
        JS);

    $printMenu = 'button[aria-haspopup="menu"]:has-text("Imprimir")';

    $page->keys($printMenu, 'Enter')
        ->keys('[role="menuitem"]:has-text("Imprimir ficha técnica")', 'Enter')
        ->assertScript('window.waitForPrint(1)')
        ->assertScript('window.printedSheet.includes("Sarja especial")')
        ->assertScript('window.printedSheet.includes("R$")', false)
        ->assertScript('window.printedControls', 0)
        ->assertScript('document.documentElement.scrollWidth <= window.innerWidth')
        ->click($printMenu)
        ->click('[role="menuitem"]:has-text("Imprimir ficha em branco")')
        ->assertScript('window.waitForPrint(2)')
        ->assertScript('window.printedSheet.includes("Ficha técnica em branco")')
        ->assertScript('window.printedSheet.includes("Ajustar a barra.")', false)
        ->assertScript('window.printedSheet.includes("Sarja especial")', false)
        ->assertNoJavaScriptErrors()
        ->screenshot(filename: "ficha-opcoes-impressao-{$width}");

    if ($admin) {
        $page->click($printMenu)
            ->click('[role="menuitem"]:has-text("Imprimir custos")')
            ->assertScript('window.waitForPrint(3)')
            ->assertScript('window.printedSheet.includes("Preço unitário")')
            ->assertScript('window.printedSheet.includes("40,00")')
            ->click('Editar custos')
            ->fill('#sheet-sale-0', '')
            ->type('#sheet-sale-0', '5200')
            ->click('[data-slot="drawer-content"] button:has-text("Imprimir custos")')
            ->assertScript('window.printedSheet.includes("52,00")')
            ->assertScript('window.printedSheet.includes("Alterações não salvas")');
    } else {
        $page->click($printMenu)
            ->assertMissing('[role="menuitem"]:has-text("Imprimir custos")')
            ->keys('[role="menu"]', 'Escape')
            ->click('Editar dados técnicos')
            ->fill('#sheet-instructions', 'Ajustar a barra e reforçar o bolso.')
            ->click('[data-slot="drawer-content"] button:has-text("Imprimir ficha técnica")')
            ->assertScript('window.printedSheet.includes("reforçar o bolso")')
            ->assertScript('window.printedSheet.includes("Alterações não salvas")');
    }

    $page->assertNoJavaScriptErrors();
    expect($sheet->fresh()->instructions)->toBe('Ajustar a barra.');
})->with([[false, 390], [true, 1366]]);
