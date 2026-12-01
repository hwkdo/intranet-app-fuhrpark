<?php

declare(strict_types=1);

namespace Hwkdo\IntranetAppFuhrpark;

use Hwkdo\IntranetAppBase\Interfaces\ProvidesBackgroundActivitiesInterface;
use Hwkdo\IntranetAppFuhrpark\Background\FuhrparkBackgroundActivities;
use Hwkdo\IntranetAppBase\Data\NotificationTypeDefinition;
use Hwkdo\IntranetAppBase\Data\SearchActionDefinition;
use Hwkdo\IntranetAppBase\Interfaces\DashboardWidgetProviderInterface;
use Hwkdo\IntranetAppBase\Interfaces\IntranetAppInterface;
use Hwkdo\IntranetAppBase\Interfaces\ProvidesDashboardWidgetsInterface;
use Hwkdo\IntranetAppBase\Interfaces\ProvidesNotificationsInterface;
use Hwkdo\IntranetAppBase\Interfaces\ProvidesSearchActionsInterface;
use Hwkdo\IntranetAppBase\Interfaces\ProvidesTasksInterface;
use Hwkdo\IntranetAppBase\Interfaces\TaskProviderInterface;
use Hwkdo\IntranetAppFuhrpark\Dashboard\FuhrparkDashboardWidgetProvider;
use Hwkdo\IntranetAppFuhrpark\Data\AppSettings;
use Hwkdo\IntranetAppFuhrpark\Mcp\Servers\FuhrparkServer;
use Hwkdo\IntranetAppFuhrpark\Tasks\DriverLicenseTaskProvider;
use Hwkdo\IntranetAppFuhrpark\Tasks\MissingLogbookTaskProvider;
use Hwkdo\IntranetAppFuhrpark\Tasks\NoShowBookingTaskProvider;
use Illuminate\Support\Collection;

class IntranetAppFuhrpark implements IntranetAppInterface, ProvidesBackgroundActivitiesInterface, ProvidesDashboardWidgetsInterface, ProvidesNotificationsInterface, ProvidesSearchActionsInterface, ProvidesTasksInterface
{
    public static function app_name(): string
    {
        return 'Fuhrpark';
    }

    public static function app_icon(): string
    {
        return 'truck';
    }

    public static function identifier(): string
    {
        return 'fuhrpark';
    }

    public static function roles_admin(): Collection
    {
        return collect(config('intranet-app-fuhrpark.roles.admin'));
    }

    public static function roles_user(): Collection
    {
        return collect(config('intranet-app-fuhrpark.roles.user'));
    }

    public static function userSettingsClass(): ?string
    {
        return null;
    }

    public static function appSettingsClass(): ?string
    {
        return AppSettings::class;
    }

    public static function mcpServers(): array
    {
        return [
            'fuhrpark' => [
                'class' => FuhrparkServer::class,
                'middleware' => ['auth:api'],
            ],
        ];
    }

    /**
     * @return array<class-string<TaskProviderInterface>>
     */
    public static function taskProviders(): array
    {
        return [
            MissingLogbookTaskProvider::class,
            NoShowBookingTaskProvider::class,
            DriverLicenseTaskProvider::class,
        ];
    }

    /**
     * @return array<class-string<DashboardWidgetProviderInterface>>
     */
    public static function dashboardWidgetProviders(): array
    {
        return [
            FuhrparkDashboardWidgetProvider::class,
        ];
    }

    public static function notificationTypes(): array
    {
        return [
            new NotificationTypeDefinition(
                key: 'fuhrpark.booking_cancelled',
                label: 'Buchung gelöscht',
                appIdentifier: self::identifier(),
                appName: self::app_name(),
                mandatory: true,
                requiredChannels: ['mail'],
            ),
            new NotificationTypeDefinition(
                key: 'fuhrpark.booking_cancelled_admin',
                label: 'Buchung gelöscht (Admin)',
                appIdentifier: self::identifier(),
                appName: self::app_name(),
                mandatory: false,
                defaultEnabled: true,
            ),
            new NotificationTypeDefinition(
                key: 'fuhrpark.vehicle_damage',
                label: 'Fahrzeugschaden gemeldet',
                appIdentifier: self::identifier(),
                appName: self::app_name(),
                mandatory: true,
                requiredChannels: ['mail'],
            ),
            new NotificationTypeDefinition(
                key: 'fuhrpark.project_trip',
                label: 'Projektfahrt erfasst',
                appIdentifier: self::identifier(),
                appName: self::app_name(),
                mandatory: false,
                defaultEnabled: true,
            ),
            new NotificationTypeDefinition(
                key: 'fuhrpark.project_trip_changed',
                label: 'Projektfahrt geändert',
                appIdentifier: self::identifier(),
                appName: self::app_name(),
                mandatory: false,
                defaultEnabled: true,
            ),
        ];
    }

    public static function searchActions(): array
    {
        return [
            new SearchActionDefinition(
                key: 'fuhrpark.book',
                title: 'Fahrzeug buchen',
                keywords: ['fahrzeug buchen', 'auto buchen', 'fuhrpark'],
                routeName: 'apps.fuhrpark.index',
                appIdentifier: self::identifier(),
                appName: self::app_name(),
                icon: self::app_icon(),
                permission: 'see-app-fuhrpark',
                subtitle: self::app_name(),
                sort: 100,
            ),
            new SearchActionDefinition(
                key: 'fuhrpark.fahrtenbuch',
                title: 'Fahrtenbuch',
                keywords: ['fahrtenbuch', 'fahrtenbuch eintragen', 'meine buchungen', 'fuhrpark buchungen'],
                routeName: 'apps.fuhrpark.meine',
                appIdentifier: self::identifier(),
                appName: self::app_name(),
                icon: 'clipboard-document-list',
                permission: 'see-app-fuhrpark',
                subtitle: self::app_name(),
                sort: 110,
            ),
            new SearchActionDefinition(
                key: 'fuhrpark.fuehrerscheine',
                title: 'Führerscheine',
                keywords: ['führerscheine', 'führerschein', 'fuehrerscheine', 'fuehrerschein', 'führerscheinkontrolle'],
                routeName: 'apps.fuhrpark.fuehrerscheine',
                appIdentifier: self::identifier(),
                appName: self::app_name(),
                icon: 'identification',
                permission: 'fuhrpark.manage-driver-licenses',
                subtitle: self::app_name(),
                sort: 120,
            ),
        ];
    }

    public static function backgroundActivities(): array
    {
        return FuhrparkBackgroundActivities::definitions();
    }


}
