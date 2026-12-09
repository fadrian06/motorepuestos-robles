<?php

declare(strict_types=1);

namespace App\Enums;

/** @mago-expect lint:too-many-enum-cases */
enum Permission
{
    case ViewSellers;
    case RegisterSeller;
    case ResetPermissions;
    case ViewClients;
    case RegisterClient;
    case UpdateClient;
    case DeleteClient;
    case UpdateExchangeRates;
    case ViewSuppliers;
    case RegisterSupplier;
    case UpdateSupplier;
    case DeleteSupplier;
    case ViewProducts;
    case RegisterProduct;
    case UpdateProduct;
    case DeleteProduct;
    case ViewPurchases;
    case RegisterPurchase;
    case UpdatePurchase;
    case DeletePurchase;
    case VerifyPurchase;
    case ViewSales;
    case RegisterSale;
    case ManageBackups;

    /** @return string[] */
    public static function names(): array
    {
        return array_map(
            static fn(Permission $permission): string => $permission->name,
            self::cases(),
        );
    }

    public function name(): string
    {
        return match ($this) {
            Permission::ViewSellers => 'Ver Vendedores',
            Permission::RegisterSeller => 'Registrar Vendedores',
            Permission::ResetPermissions => 'Gestionar Permisos',
            Permission::ViewClients => 'Ver Clientes',
            Permission::RegisterClient => 'Registrar Clientes',
            Permission::UpdateClient => 'Modificar Clientes',
            Permission::DeleteClient => 'Eliminar Clientes',
            Permission::UpdateExchangeRates => 'Actualizar Tasas de Cambio',
            Permission::ViewSuppliers => 'Ver Proveedores',
            Permission::RegisterSupplier => 'Registrar Proveedores',
            Permission::UpdateSupplier => 'Modificar Proveedores',
            Permission::DeleteSupplier => 'Eliminar Proveedores',
            Permission::ViewProducts => 'Ver Catálogo de Productos',
            Permission::RegisterProduct => 'Registrar Productos',
            Permission::UpdateProduct => 'Modificar Productos',
            Permission::DeleteProduct => 'Eliminar Productos',
            Permission::ViewPurchases => 'Ver Compras',
            Permission::RegisterPurchase => 'Registrar Compras',
            Permission::UpdatePurchase => 'Modificar Compras',
            Permission::DeletePurchase => 'Eliminar Compras',
            Permission::VerifyPurchase => 'Verificar Compras',
            Permission::ViewSales => 'Ver Ventas',
            Permission::RegisterSale => 'Registrar Ventas',
            Permission::ManageBackups => 'Gestionar Respaldos',
        };
    }

    public function description(): string
    {
        return match ($this) {
            Permission::ViewSellers
                => 'Permite visualizar el listado del equipo de vendedores.',
            Permission::RegisterSeller
                => 'Permite crear cuentas para nuevos vendedores.',
            Permission::ResetPermissions
                => 'Permite modificar permisos de otros usuarios.',
            Permission::ViewClients
                => 'Permite consultar el listado y directorio de clientes.',
            Permission::RegisterClient
                => 'Permite dar de alta a nuevos compradores.',
            Permission::UpdateClient
                => 'Permite editar la información de clientes.',
            Permission::DeleteClient
                => 'Permite borrar registros de clientes del sistema.',
            Permission::UpdateExchangeRates
                => 'Permite actualizar las tasas de cambio USD/VES y USD/COP.',
            Permission::ViewSuppliers
                => 'Permite visualizar el listado de proveedores.',
            Permission::RegisterSupplier
                => 'Permite registrar nuevos proveedores.',
            Permission::UpdateSupplier
                => 'Permite actualizar la información de proveedores.',
            Permission::DeleteSupplier
                => 'Permite eliminar proveedores del sistema.',
            Permission::ViewProducts
                => 'Permite consultar el catálogo de productos y sus precios.',
            Permission::RegisterProduct
                => 'Permite dar de alta nuevos productos al catálogo.',
            Permission::UpdateProduct
                => 'Permite modificar los datos y precios de los productos.',
            Permission::DeleteProduct
                => 'Permite eliminar productos del catálogo.',
            Permission::ViewPurchases
                => 'Permite consultar el historial de compras por lote.',
            Permission::RegisterPurchase
                => 'Permite registrar nuevas órdenes de compra por lote.',
            Permission::UpdatePurchase
                => 'Permite modificar compras no verificadas.',
            Permission::DeletePurchase
                => 'Permite anular o eliminar compras no verificadas.',
            Permission::VerifyPurchase
                => 'Permite verificar compras e incorporarlas al inventario.',
            Permission::ViewSales
                => 'Permite consultar el historial de ventas y comprobantes.',
            Permission::RegisterSale
                => 'Permite registrar ventas y emitir sus comprobantes.',
            Permission::ManageBackups
                => 'Permite crear y restaurar respaldos de la base de datos.',
        };
    }

    public function category(): string
    {
        return match ($this) {
            Permission::ViewSellers,
            Permission::RegisterSeller,
            Permission::ResetPermissions,
                => 'Vendedores',
            Permission::ViewClients,
            Permission::RegisterClient,
            Permission::UpdateClient,
            Permission::DeleteClient,
                => 'Clientes',
            Permission::UpdateExchangeRates => 'Cotizaciones',
            Permission::ViewSuppliers,
            Permission::RegisterSupplier,
            Permission::UpdateSupplier,
            Permission::DeleteSupplier,
                => 'Proveedores',
            Permission::ViewProducts,
            Permission::RegisterProduct,
            Permission::UpdateProduct,
            Permission::DeleteProduct,
                => 'Productos',
            Permission::ViewPurchases,
            Permission::RegisterPurchase,
            Permission::UpdatePurchase,
            Permission::DeletePurchase,
            Permission::VerifyPurchase,
                => 'Compras',
            Permission::ViewSales, Permission::RegisterSale => 'Ventas',
            Permission::ManageBackups => 'Sistema',
        };
    }
}
