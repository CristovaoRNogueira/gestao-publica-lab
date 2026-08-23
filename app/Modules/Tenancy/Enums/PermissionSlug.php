<?php

namespace App\Modules\Tenancy\Enums;

enum PermissionSlug: string
{
    case MEMBERSHIPS_MANAGE = 'memberships.manage';
    case MEMBERSHIPS_ROLES_MANAGE = 'memberships.roles.manage';
    case ROLES_VIEW = 'roles.view';
    case ROLES_CREATE = 'roles.create';
    case ROLES_UPDATE = 'roles.update';
    case ROLES_DELETE = 'roles.delete';
    case ROLES_PERMISSIONS_MANAGE = 'roles.permissions.manage';

    case ORGANIZATION_UNITS_VIEW = 'organization_units.view';
    case ORGANIZATION_UNITS_CREATE = 'organization_units.create';
    case ORGANIZATION_UNITS_UPDATE = 'organization_units.update';
    case ORGANIZATION_UNITS_DELETE = 'organization_units.delete';

    case ORGANIZATION_SCOPE_GLOBAL = 'organization.scope.global';

    case INVITATIONS_VIEW = 'invitations.view';
    case INVITATIONS_MANAGE = 'invitations.manage';

    case ACTIONS_VIEW = 'actions.view';
    case ACTIONS_CREATE = 'actions.create';
    case ACTIONS_UPDATE = 'actions.update';
    case ACTIONS_DELETE = 'actions.delete';

    case PROCESSES_VIEW = 'processes.view';
    case PROCESSES_CREATE = 'processes.create';
    case PROCESSES_UPDATE = 'processes.update';
    case PROCESSES_DELETE = 'processes.delete';
    case PROCESSES_TRAMITAR = 'processes.tramitar';

    public static function defaultAdminSlugs(): array
    {
        return [
            self::MEMBERSHIPS_MANAGE->value,
            self::MEMBERSHIPS_ROLES_MANAGE->value,
            self::INVITATIONS_VIEW->value,
            self::INVITATIONS_MANAGE->value,
            self::ROLES_VIEW->value,
            self::ROLES_CREATE->value,
            self::ROLES_UPDATE->value,
            self::ROLES_DELETE->value,
            self::ROLES_PERMISSIONS_MANAGE->value,
            self::ORGANIZATION_UNITS_VIEW->value,
            self::ORGANIZATION_UNITS_CREATE->value,
            self::ORGANIZATION_UNITS_UPDATE->value,
            self::ORGANIZATION_UNITS_DELETE->value,
            self::ORGANIZATION_SCOPE_GLOBAL->value,

            self::ACTIONS_VIEW->value,
            self::ACTIONS_CREATE->value,
            self::ACTIONS_UPDATE->value,
            self::ACTIONS_DELETE->value,

            self::PROCESSES_VIEW->value,
            self::PROCESSES_CREATE->value,
            self::PROCESSES_UPDATE->value,
            self::PROCESSES_DELETE->value,
            self::PROCESSES_TRAMITAR->value,
        ];
    }

    public function label(): string
    {
        return match ($this) {
            self::MEMBERSHIPS_MANAGE => 'Gerenciar acesso de pessoas',
            self::MEMBERSHIPS_ROLES_MANAGE => 'Definir funções dos membros',
            self::ROLES_VIEW => 'Visualizar funções',
            self::ROLES_CREATE => 'Criar funções',
            self::ROLES_UPDATE => 'Editar funções',
            self::ROLES_DELETE => 'Excluir funções',
            self::ROLES_PERMISSIONS_MANAGE => 'Alterar permissões das funções',

            self::ORGANIZATION_UNITS_VIEW => 'Visualizar unidades',
            self::ORGANIZATION_UNITS_CREATE => 'Criar unidades',
            self::ORGANIZATION_UNITS_UPDATE => 'Editar unidades',
            self::ORGANIZATION_UNITS_DELETE => 'Excluir unidades',
            self::ORGANIZATION_SCOPE_GLOBAL => 'Escopo global no tenant',
            self::INVITATIONS_VIEW => 'Visualizar convites',
            self::INVITATIONS_MANAGE => 'Gerenciar convites',

            self::ACTIONS_VIEW => 'Visualizar Ações',
            self::ACTIONS_CREATE => 'Criar Ações',
            self::ACTIONS_UPDATE => 'Editar Ações',
            self::ACTIONS_DELETE => 'Excluir Ações',

            self::PROCESSES_VIEW => 'Visualizar Processos',
            self::PROCESSES_CREATE => 'Criar Processos',
            self::PROCESSES_UPDATE => 'Editar Processos',
            self::PROCESSES_DELETE => 'Excluir Processos',
            self::PROCESSES_TRAMITAR => 'Tramitar Processos',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::MEMBERSHIPS_MANAGE => 'Permite ativar e desativar membros.',
            self::MEMBERSHIPS_ROLES_MANAGE => 'Permite definir as funções que cada pessoa exerce.',
            self::ROLES_VIEW => 'Permite visualizar todas as funções.',
            self::ROLES_CREATE => 'Permite criar novas funções.',
            self::ROLES_UPDATE => 'Permite atualizar os dados das funções.',
            self::ROLES_DELETE => 'Permite excluir funções.',
            self::ROLES_PERMISSIONS_MANAGE => 'Permite gerenciar as permissões atreladas a cada função.',

            self::ORGANIZATION_UNITS_VIEW => 'Permite visualizar a lista e os detalhes das unidades.',
            self::ORGANIZATION_UNITS_CREATE => 'Permite criar novas unidades.',
            self::ORGANIZATION_UNITS_UPDATE => 'Permite atualizar os dados ou mover as unidades.',
            self::ORGANIZATION_UNITS_DELETE => 'Permite excluir unidades.',
            self::ORGANIZATION_SCOPE_GLOBAL => 'Concede acesso administrativo em todo o Tenant, sem restrição por unidade.',
            self::INVITATIONS_VIEW => 'Permite visualizar a lista e detalhes dos convites.',
            self::INVITATIONS_MANAGE => 'Permite criar, revogar e reenviar convites.',

            self::ACTIONS_VIEW => 'Permite visualizar ações e atividades.',
            self::ACTIONS_CREATE => 'Permite criar novas ações e atividades.',
            self::ACTIONS_UPDATE => 'Permite editar ações e atividades.',
            self::ACTIONS_DELETE => 'Permite excluir ações e atividades.',

            self::PROCESSES_VIEW => 'Permite visualizar processos.',
            self::PROCESSES_CREATE => 'Permite criar novos processos.',
            self::PROCESSES_UPDATE => 'Permite editar processos.',
            self::PROCESSES_DELETE => 'Permite excluir processos.',
            self::PROCESSES_TRAMITAR => 'Permite tramitar processos entre unidades.',
        };
    }
}
