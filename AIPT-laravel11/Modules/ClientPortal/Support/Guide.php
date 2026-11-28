<?php

namespace Modules\ClientPortal\Support;

class Guide
{
    /**
     * Order of the client tutorial. Access limits which Open button is shown.
     *
     * @return array<int, array{id: string, icon: string, route: ?string, access: ?string, auth: bool}>
     */
    public static function sections(): array
    {
        return [
            ['id' => 'signin', 'icon' => 'fa-right-to-bracket', 'route' => 'client.login', 'access' => null, 'auth' => false],
            ['id' => 'language', 'icon' => 'fa-language', 'route' => null, 'access' => null, 'auth' => false],
            ['id' => 'profile', 'icon' => 'fa-user', 'route' => 'client.profile', 'access' => null, 'auth' => true],
            ['id' => 'dashboard', 'icon' => 'fa-house', 'route' => 'client.dashboard', 'access' => null, 'auth' => true],
            ['id' => 'trademarks', 'icon' => 'fa-trademark', 'route' => 'client.trademarks.index', 'access' => 'trademark', 'auth' => true],
            ['id' => 'patents', 'icon' => 'fa-lightbulb', 'route' => 'client.patents.index', 'access' => 'patent', 'auth' => true],
            ['id' => 'cases', 'icon' => 'fa-gavel', 'route' => 'client.cases.index', 'access' => 'litigation', 'auth' => true],
            ['id' => 'statements', 'icon' => 'fa-file-invoice-dollar', 'route' => 'client.accounting.statements.index', 'access' => 'accounting', 'auth' => true],
            ['id' => 'poa', 'icon' => 'fa-file-signature', 'route' => 'client.poa.create', 'access' => null, 'auth' => true],
            ['id' => 'notes', 'icon' => 'fa-sticky-note', 'route' => 'client.notes.index', 'access' => null, 'auth' => true],
            ['id' => 'updates', 'icon' => 'fa-bullhorn', 'route' => 'client.updates.index', 'access' => null, 'auth' => true],
            ['id' => 'help', 'icon' => 'fa-bell', 'route' => null, 'access' => null, 'auth' => false],
        ];
    }
}
