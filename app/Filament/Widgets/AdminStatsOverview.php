<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Filament\Resources\BottleDesignResource;
use App\Filament\Resources\OrderResource;
use App\Filament\Resources\ProductResource;
use App\Models\BottleVariant;
use App\Models\Order;
use App\Models\Product;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AdminStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    protected function getStats(): array
    {
        $lowStockThreshold = 5;

        return [
            Stat::make(__('New orders'), Order::query()->where('status', OrderStatus::New)->count())
                ->description(__('Awaiting confirmation'))
                ->descriptionIcon('heroicon-m-shopping-bag')
                ->color('gray')
                ->url(OrderResource::getUrl('index')),
            Stat::make(__('In production'), Order::query()->where('status', OrderStatus::InProduction)->count())
                ->description(__('Currently being blended'))
                ->descriptionIcon('heroicon-m-beaker')
                ->color('warning')
                ->url(OrderResource::getUrl('index')),
            Stat::make(__('Active products'), Product::query()->where('is_active', true)->count())
                ->description(__('Visible in the storefront'))
                ->descriptionIcon('heroicon-m-sparkles')
                ->color('success')
                ->url(ProductResource::getUrl('index')),
            Stat::make(__('Low stock variants'), BottleVariant::query()->where('stock', '<=', $lowStockThreshold)->count())
                ->description(__('Bottle variants with :count or fewer units', ['count' => $lowStockThreshold]))
                ->descriptionIcon('heroicon-m-cube')
                ->color('danger')
                ->url(BottleDesignResource::getUrl('index')),
        ];
    }
}
