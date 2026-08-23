import { Head, usePage, Link, router } from '@inertiajs/react';
import { AppLayout } from '../layouts/AppLayout';
import { EmptyState } from '../components/ui/EmptyState';
import { formatOccurrence, formatGroupedOccurrences, formatDueDate, getAppTimezone } from '../utils/date';
import { useState } from 'react';

interface AuthProps {
    auth: {
        user: { id: number; name: string; email: string } | null;
        tenant: { id: number; name: string; slug: string } | null;
        tenants: Array<{ id: number; name: string; slug: string }>;
        capabilities: string[];
    };
    [key: string]: unknown;
}

interface ActionSummary {
    id: number;
    title: string;
    due_date: string | null;
    due_date_local?: string | null;
    organization_unit?: { id: number; name: string } | null;
    responsible?: { id: number; name: string } | null;
    occurrences?: Array<{ id: number; start_at: string; end_at: string | null; all_day: boolean }>;
}

interface UserStats {
    pendentes: number;
    em_andamento: number;
    atrasadas: number;
    concluidas: number;
}

interface UserLists {
    hoje: ActionSummary[];
    proximas_atividades: ActionSummary[];
    proximos_prazos: ActionSummary[];
    recentes: ActionSummary[];
}

interface AdminStats {
    pendentes: number;
    andamento: number;
    atrasadas: number;
    concluidas: number;
    units: Array<{
        id: number;
        name: string;
        stats: {
            pendentes: number;
            andamento: number;
            atrasadas: number;
            concluidas: number;
        };
        actions: ActionSummary[];
    }>;
}

interface CalendarTransversalItem {
    id: number;
    action_id: number;
    title: string;
    start_at: string;
    end_at: string | null;
    all_day: boolean;
    status: string;
    unit: string | null;
}

interface Stats {
    user?: UserStats;
    user_lists?: UserLists;
    admin?: AdminStats;
    is_manager?: boolean;
    calendar_transversal?: CalendarTransversalItem[];
}

function AdminConsolidatedView({ stats }: { stats: any }) {
    const [viewMode, setViewMode] = useState<'kanban' | 'list'>('kanban');

    // Process filters
    const handleFilterChange = (key: string, value: string) => {
        const query = new URLSearchParams(window.location.search);
        if (value) {
            query.set(`admin_${key}`, value);
        } else {
            query.delete(`admin_${key}`);
        }
        router.get(window.location.pathname, Object.fromEntries(query.entries()), { preserveState: true, preserveScroll: true });
    };

    const actions = stats.admin_actions || [];

    // Group by unit
    const groups: Record<string, { id: number; name: string; items: any[] }> = {};

    // Ensure all units exist in groups to show empty ones? Or just those with actions?
    // Let's group by what we have. If no unit, put in "Sem Unidade"
    actions.forEach((action: any) => {
        const unitId = action.organization_unit?.id || 'none';
        const unitName = action.organization_unit?.name || 'Geral / Sem Unidade';
        if (!groups[unitId]) {
            groups[unitId] = { id: unitId as number, name: unitName, items: [] };
        }
        groups[unitId].items.push(action);
    });

    const units = Object.values(groups).sort((a, b) => a.name.localeCompare(b.name));

    return (
        <div className="bg-white dark:bg-gray-800 shadow rounded-lg p-4 sm:p-6 mb-6">
            <h3 className="text-lg font-semibold text-gray-800 dark:text-white mb-4">Visão Consolidada (Organização)</h3>

            {/* KPIs Consolidados */}
            <div className="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
                <Link href="/actions?status=open" className="block bg-blue-50 dark:bg-blue-900/30 p-4 rounded-lg text-center shadow-sm hover:shadow-md hover:-translate-y-1 transition-all focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <p className="text-blue-600 dark:text-blue-400 text-sm font-semibold uppercase tracking-wide">Pendentes</p>
                    <p className="text-3xl font-bold text-blue-800 dark:text-blue-200">{stats.admin.pendentes}</p>
                </Link>
                <Link href="/actions?status=in_progress" className="block bg-yellow-50 dark:bg-yellow-900/30 p-4 rounded-lg text-center shadow-sm hover:shadow-md hover:-translate-y-1 transition-all focus:outline-none focus:ring-2 focus:ring-yellow-500">
                    <p className="text-yellow-600 dark:text-yellow-400 text-sm font-semibold uppercase tracking-wide">Em Andamento</p>
                    <p className="text-3xl font-bold text-yellow-800 dark:text-yellow-200">{stats.admin.andamento}</p>
                </Link>
                <Link href="/actions?overdue=1" className="block bg-red-50 dark:bg-red-900/30 p-4 rounded-lg text-center shadow-sm hover:shadow-md hover:-translate-y-1 transition-all focus:outline-none focus:ring-2 focus:ring-red-500">
                    <p className="text-red-600 dark:text-red-400 text-sm font-semibold uppercase tracking-wide">Atrasadas</p>
                    <p className="text-3xl font-bold text-red-800 dark:text-red-200">{stats.admin.atrasadas}</p>
                </Link>
                <Link href="/actions?status=completed" className="block bg-green-50 dark:bg-green-900/30 p-4 rounded-lg text-center shadow-sm hover:shadow-md hover:-translate-y-1 transition-all focus:outline-none focus:ring-2 focus:ring-green-500">
                    <p className="text-green-600 dark:text-green-400 text-sm font-semibold uppercase tracking-wide">Concluídas</p>
                    <p className="text-3xl font-bold text-green-800 dark:text-green-200">{stats.admin.concluidas}</p>
                </Link>
            </div>

            {/* Filtros e Controles */}
            <div className="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 mb-6">
                <div className="flex flex-wrap gap-2 w-full lg:w-auto">
                    <select
                        value={stats.admin_filters?.unit || ''}
                        onChange={(e) => handleFilterChange('unit', e.target.value)}
                        className="text-sm border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-md shadow-sm focus:border-primary-500 focus:ring-primary-500 flex-1 min-w-[150px]"
                    >
                        <option value="">Todas as Unidades</option>
                        {stats.admin_units_list?.map((u: any) => (
                            <option key={u.id} value={u.id}>{u.name}</option>
                        ))}
                    </select>
                    <select
                        value={stats.admin_filters?.status || ''}
                        onChange={(e) => handleFilterChange('status', e.target.value)}
                        className="text-sm border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-md shadow-sm focus:border-primary-500 focus:ring-primary-500"
                    >
                        <option value="">Todos os Status</option>
                        <option value="open">Pendentes</option>
                        <option value="in_progress">Em Andamento</option>
                        <option value="completed">Concluídas</option>
                    </select>
                    <select
                        value={stats.admin_filters?.priority || ''}
                        onChange={(e) => handleFilterChange('priority', e.target.value)}
                        className="text-sm border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-md shadow-sm focus:border-primary-500 focus:ring-primary-500"
                    >
                        <option value="">Todas as Prioridades</option>
                        <option value="low">Baixa</option>
                        <option value="medium">Média</option>
                        <option value="high">Alta</option>
                        <option value="urgent">Urgente</option>
                    </select>
                    <select
                        value={stats.admin_filters?.responsible || ''}
                        onChange={(e) => handleFilterChange('responsible', e.target.value)}
                        className="text-sm border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-md shadow-sm focus:border-primary-500 focus:ring-primary-500 flex-1 min-w-[150px]"
                    >
                        <option value="">Qualquer Responsável</option>
                        {stats.admin_users_list?.map((u: any) => (
                            <option key={u.id} value={u.id}>{u.name}</option>
                        ))}
                    </select>
                </div>

                <div className="flex bg-gray-100 dark:bg-gray-700 rounded-lg p-1 self-end lg:self-auto shrink-0">
                    <button
                        onClick={() => setViewMode('kanban')}
                        className={`px-3 py-1.5 text-sm font-medium rounded-md transition-colors ${viewMode === 'kanban' ? 'bg-white dark:bg-gray-600 text-gray-900 dark:text-white shadow' : 'text-gray-500 dark:text-gray-300 hover:text-gray-700 dark:hover:text-gray-100'}`}
                    >
                        Kanban
                    </button>
                    <button
                        onClick={() => setViewMode('list')}
                        className={`px-3 py-1.5 text-sm font-medium rounded-md transition-colors ${viewMode === 'list' ? 'bg-white dark:bg-gray-600 text-gray-900 dark:text-white shadow' : 'text-gray-500 dark:text-gray-300 hover:text-gray-700 dark:hover:text-gray-100'}`}
                    >
                        Lista
                    </button>
                </div>
            </div>

            {/* Conteúdo */}
            {units.length === 0 ? (
                <div className="text-center py-8 text-gray-500 dark:text-gray-400 bg-gray-50 dark:bg-gray-900/50 rounded-lg">
                    Nenhuma ação encontrada para os filtros selecionados.
                </div>
            ) : (
                <div className="space-y-8">
                    {units.map(unit => (
                        <div key={unit.id} className="border border-gray-200 dark:border-gray-700 rounded-xl overflow-hidden">
                            <div className="bg-gray-50 dark:bg-gray-800 px-4 py-3 border-b border-gray-200 dark:border-gray-700">
                                <h4 className="font-semibold text-gray-800 dark:text-gray-200">{unit.name}</h4>
                            </div>
                            <div className="p-4 bg-white dark:bg-gray-900">
                                {viewMode === 'kanban' ? (
                                    <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
                                        <div className="flex flex-col gap-2">
                                            <h5 className="text-xs font-semibold text-gray-500 uppercase">Pendentes ({unit.items.filter(i => i.status === 'open').length})</h5>
                                            <div className="space-y-2">
                                                {unit.items.filter(i => i.status === 'open').map(item => <ActionCard key={item.id} action={item} />)}
                                            </div>
                                        </div>
                                        <div className="flex flex-col gap-2">
                                            <h5 className="text-xs font-semibold text-gray-500 uppercase">Em Andamento ({unit.items.filter(i => i.status === 'in_progress').length})</h5>
                                            <div className="space-y-2">
                                                {unit.items.filter(i => i.status === 'in_progress').map(item => <ActionCard key={item.id} action={item} />)}
                                            </div>
                                        </div>
                                        <div className="flex flex-col gap-2">
                                            <h5 className="text-xs font-semibold text-gray-500 uppercase">Concluídas ({unit.items.filter(i => i.status === 'completed').length})</h5>
                                            <div className="space-y-2">
                                                {unit.items.filter(i => i.status === 'completed').map(item => <ActionCard key={item.id} action={item} />)}
                                            </div>
                                        </div>
                                    </div>
                                ) : (
                                    <div className="hidden md:block overflow-x-auto">
                                        <table className="w-full text-left text-sm">
                                            <thead>
                                                <tr className="border-b border-gray-200 dark:border-gray-700 text-gray-500">
                                                    <th className="pb-2 font-medium">Ação</th>
                                                    <th className="pb-2 font-medium">Responsável</th>
                                                    <th className="pb-2 font-medium">Status</th>
                                                    <th className="pb-2 font-medium">Prazo</th>
                                                </tr>
                                            </thead>
                                            <tbody className="divide-y divide-gray-100 dark:divide-gray-800">
                                                {unit.items.map(item => (
                                                    <tr key={item.id} className="hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors group">
                                                        <td className="py-3 pr-4">
                                                            <Link href={`/actions/${item.id}`} className="font-medium text-gray-900 dark:text-gray-100 group-hover:text-primary-600 dark:group-hover:text-primary-400">
                                                                {item.title}
                                                            </Link>
                                                        </td>
                                                        <td className="py-3 pr-4 text-gray-600 dark:text-gray-400">{item.responsible?.name || '-'}</td>
                                                        <td className="py-3 pr-4">
                                                            <span className={`px-2 py-0.5 text-[10px] font-semibold rounded-full uppercase tracking-wider ${item.status === 'completed' ? 'bg-green-100 text-green-800' : (item.status === 'in_progress' ? 'bg-blue-100 text-blue-800' : 'bg-yellow-100 text-yellow-800')}`}>
                                                                {item.status === 'completed' ? 'Concluída' : (item.status === 'in_progress' ? 'Em Andamento' : 'Pendente')}
                                                            </span>
                                                        </td>
                                                        <td className="py-3 text-gray-500">{item.due_date_local ? formatDueDate(item.due_date_local) : '-'}</td>
                                                    </tr>
                                                ))}
                                            </tbody>
                                        </table>
                                    </div>
                                )}

                                {/* Mobile List View (Cards) */}
                                {viewMode === 'list' && (
                                    <div className="md:hidden space-y-3 mt-3">
                                        {unit.items.map(item => <ActionCard key={item.id} action={item} />)}
                                    </div>
                                )}
                            </div>
                        </div>
                    ))}
                </div>
            )}
        </div>
    );
}

function ActionCard({ action }: { action: any }) {
    return (
        <Link href={`/actions/${action.id}`} className="block bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg p-3 hover:shadow-md transition-all hover:border-primary-300 dark:hover:border-primary-700">
            <div className="flex justify-between items-start mb-2">
                <h6 className="text-sm font-medium text-gray-900 dark:text-gray-100 line-clamp-2 leading-tight">{action.title}</h6>
                <span className={`shrink-0 ml-2 px-1.5 py-0.5 text-[9px] font-bold rounded-full uppercase tracking-wider ${action.status === 'completed' ? 'bg-green-100 text-green-800' : (action.status === 'in_progress' ? 'bg-blue-100 text-blue-800' : 'bg-yellow-100 text-yellow-800')}`}>
                    {action.status === 'completed' ? 'Concluída' : (action.status === 'in_progress' ? 'Em And.' : 'Pendente')}
                </span>
            </div>
            <div className="flex justify-between items-end">
                <div className="text-xs text-gray-500 dark:text-gray-400">
                    <div className="flex items-center gap-1">
                        <svg className="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                        <span className="truncate max-w-[100px]">{action.responsible?.name || 'Não atribuído'}</span>
                    </div>
                </div>
                {action.due_date_local && (
                    <div className="text-[10px] font-medium text-gray-400 dark:text-gray-500">
                        {formatDueDate(action.due_date_local)}
                    </div>
                )}
            </div>
        </Link>
    );
}




export default function Dashboard({ stats }: { stats?: Stats }) {
    const { auth } = usePage<AuthProps>().props;

    return (
        <>
            <Head title="Dashboard" />

            <div className="max-w-7xl mx-auto">
                <div className="mb-6">
                    <h1 className="text-2xl font-bold text-gray-900 dark:text-white">Dashboard</h1>
                </div>

                {auth.tenant ? (
                    <div className="space-y-6">
                        <div className="bg-white dark:bg-gray-800 shadow rounded-lg p-6">
                            <h2 className="text-lg font-semibold text-gray-900 dark:text-white mb-2">
                                Bem-vindo, {auth.user?.name}
                            </h2>
                            <p className="text-sm text-gray-500 dark:text-gray-400">
                                Você está logado na organização <span className="font-medium text-gray-900 dark:text-white">{auth.tenant.name}</span>.
                            </p>
                        </div>

                        {/* Dashboard da Organização (Super Admin) - MOVED TO TOP */}
                        {stats?.admin && <AdminConsolidatedView stats={stats} />}


                        {/* Calendário / Agenda - Transversal para todos */}
                        {stats?.calendar_transversal && (
                            <div className="bg-white dark:bg-gray-800 shadow rounded-lg p-6 mb-6">
                                <div className="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-4 gap-2">
                                    <h3 className="text-lg font-semibold text-gray-800 dark:text-white">Calendário / Agenda</h3>
                                    <Link href="/calendar" className="text-sm font-medium text-primary-600 hover:text-primary-500 dark:text-primary-400 dark:hover:text-primary-300 flex items-center">
                                        Ver calendário completo
                                        <svg className="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M9 5l7 7-7 7" />
                                        </svg>
                                    </Link>
                                </div>
                                <div className="space-y-6">
                                    {stats.calendar_transversal.length === 0 ? (
                                        <p className="text-sm text-gray-500 dark:text-gray-400">Nenhuma atividade agendada recentemente.</p>
                                    ) : (
                                        Object.entries(
                                            stats.calendar_transversal.reduce((groups, occ) => {
                                                // Group by local date string
                                                const date = new Date(occ.start_at).toLocaleDateString('pt-BR', { timeZone: getAppTimezone() });

                                                let isMultiDay = false;
                                                if (occ.end_at && !occ.all_day) {
                                                    const endStr = new Date(occ.end_at).toLocaleDateString('pt-BR', { timeZone: getAppTimezone() });
                                                    if (date !== endStr) isMultiDay = true;
                                                }

                                                if (!groups[date]) groups[date] = { title: new Date(occ.start_at).toLocaleDateString('pt-BR', { timeZone: getAppTimezone(), weekday: 'long', day: '2-digit', month: 'long', year: 'numeric' }), items: [] };

                                                if (isMultiDay || occ.all_day) {
                                                    groups[date].items.push({...occ, isMultiDay, grouped_occurrences: [occ]});
                                                    return groups;
                                                }

                                                const existingAction = groups[date].items.find((i: any) => i.action_id === occ.action_id && !i.isMultiDay && !i.all_day);
                                                if (existingAction) {
                                                    existingAction.grouped_occurrences.push(occ);
                                                } else {
                                                    groups[date].items.push({...occ, isMultiDay, grouped_occurrences: [occ]});
                                                }

                                                return groups;
                                            }, {} as Record<string, { title: string, items: any[] }>)
                                        ).map(([dateKey, group]) => (
                                            <div key={dateKey}>
                                                <div className="flex items-center mb-3">
                                                    <h4 className="text-sm font-semibold text-gray-700 dark:text-gray-300 capitalize">{group.title}</h4>
                                                    <div className="ml-4 flex-grow border-t border-gray-200 dark:border-gray-700"></div>
                                                </div>
                                                <div className="space-y-3">
                                                    {group.items.map(occ => (
                                                        <Link key={occ.id} href={`/actions/${occ.action_id}`} className="block group">
                                                            <div className="flex items-start gap-3">
                                                                <div className="hidden sm:block w-24 shrink-0 pt-1 text-right text-sm font-medium text-gray-500 dark:text-gray-400">
                                                                    {formatGroupedOccurrences(occ.grouped_occurrences).map((grp, idx) => (
                                                                        <div key={idx}>{grp.times}</div>
                                                                    ))}
                                                                </div>
                                                                <div className="hidden sm:block mt-2 w-2 h-2 rounded-full shrink-0 relative top-[2px] bg-primary-500" />
                                                                <div className="flex-1 bg-gray-50 dark:bg-gray-900/50 border border-gray-100 dark:border-gray-800 rounded-lg p-3 group-hover:bg-gray-100 dark:group-hover:bg-gray-800 transition-colors">
                                                                    <div className="flex justify-between items-start">
                                                                        <div className="w-full">
                                                                            <h5 className="text-sm font-bold text-gray-900 dark:text-gray-100 mb-1">{occ.title}</h5>

                                                                            <div className="sm:hidden mb-2 text-xs font-semibold text-primary-600 dark:text-primary-400">
                                                                                {formatGroupedOccurrences(occ.grouped_occurrences).map((grp, idx) => (
                                                                                    <div key={idx}>{grp.times}</div>
                                                                                ))}
                                                                            </div>

                                                                            <div className="flex justify-between items-center w-full mt-2">
                                                                                {occ.unit ? <p className="text-xs text-gray-500 dark:text-gray-400">{occ.unit}</p> : <div></div>}
                                                                                <span className={`px-2 py-1 text-[10px] font-semibold rounded-full uppercase tracking-wider ${occ.status === 'completed' ? 'bg-green-100 text-green-800' : (occ.status === 'in_progress' ? 'bg-blue-100 text-blue-800' : 'bg-yellow-100 text-yellow-800')}`}>
                                                                                    {occ.status === 'completed' ? 'Concluída' : (occ.status === 'in_progress' ? 'Em Andamento' : 'Pendente')}
                                                                                </span>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </Link>
                                                    ))}
                                                </div>
                                            </div>
                                        ))
                                    )}
                                </div>
                            </div>
                        )}

                        {stats?.user && (
                            <div className="bg-white dark:bg-gray-800 shadow rounded-lg p-4 sm:p-6">
                                <h3 className="text-lg font-semibold mb-4 text-gray-800 dark:text-white">{stats?.is_manager ? 'Painel da Unidade' : 'Minhas Ações'}</h3>
                                <div className="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
                                    <Link href={`/actions?status=open&perspective=${stats.is_manager ? 'unit_actions' : 'my_actions'}`} className="block bg-blue-50 dark:bg-blue-900/30 p-4 rounded-lg text-center shadow-sm hover:shadow-md hover:-translate-y-1 transition-all focus:outline-none focus:ring-2 focus:ring-blue-500">
                                        <p className="text-blue-600 dark:text-blue-400 text-sm font-semibold uppercase tracking-wide">Pendentes</p>
                                        <p className="text-3xl font-bold text-blue-800 dark:text-blue-200">{stats.user.pendentes}</p>
                                    </Link>
                                    <Link href={`/actions?status=in_progress&perspective=${stats.is_manager ? 'unit_actions' : 'my_actions'}`} className="block bg-yellow-50 dark:bg-yellow-900/30 p-4 rounded-lg text-center shadow-sm hover:shadow-md hover:-translate-y-1 transition-all focus:outline-none focus:ring-2 focus:ring-yellow-500">
                                        <p className="text-yellow-600 dark:text-yellow-400 text-sm font-semibold uppercase tracking-wide">Em Andamento</p>
                                        <p className="text-3xl font-bold text-yellow-800 dark:text-yellow-200">{stats.user.em_andamento}</p>
                                    </Link>
                                    <Link href={`/actions?overdue=1&perspective=${stats.is_manager ? 'unit_actions' : 'my_actions'}`} className="block bg-red-50 dark:bg-red-900/30 p-4 rounded-lg text-center shadow-sm hover:shadow-md hover:-translate-y-1 transition-all focus:outline-none focus:ring-2 focus:ring-red-500">
                                        <p className="text-red-600 dark:text-red-400 text-sm font-semibold uppercase tracking-wide">Atrasadas</p>
                                        <p className="text-3xl font-bold text-red-800 dark:text-red-200">{stats.user.atrasadas}</p>
                                    </Link>
                                    <Link href={`/actions?status=completed&perspective=${stats.is_manager ? 'unit_actions' : 'my_actions'}`} className="block bg-green-50 dark:bg-green-900/30 p-4 rounded-lg text-center shadow-sm hover:shadow-md hover:-translate-y-1 transition-all focus:outline-none focus:ring-2 focus:ring-green-500">
                                        <p className="text-green-600 dark:text-green-400 text-sm font-semibold uppercase tracking-wide">Concluídas</p>
                                        <p className="text-3xl font-bold text-green-800 dark:text-green-200">{stats.user.concluidas}</p>
                                    </Link>
                                </div>


                                {stats?.user_lists && (
                                    <div className="grid grid-cols-1 md:grid-cols-4 gap-6">
                                        <ActionListPanel
                                            title="Atividades de Hoje"
                                            items={stats.user_lists.hoje}
                                            emptyText="Nenhuma atividade para hoje"
                                            borderColor="border-blue-500"
                                            showOccurrence
                                        />
                                        <ActionListPanel
                                            title="Próximas Atividades"
                                            items={stats.user_lists.proximas_atividades}
                                            emptyText="Nenhuma atividade agendada"
                                            borderColor="border-indigo-500"
                                            showOccurrence
                                        />
                                        <ActionListPanel
                                            title="Próximos Prazos"
                                            items={stats.user_lists.proximos_prazos}
                                            emptyText="Nenhum prazo próximo"
                                            borderColor="border-yellow-500"
                                            showDate
                                        />
                                        <ActionListPanel
                                            title="Atividades Recentes"
                                            items={stats.user_lists.recentes}
                                            emptyText="Nenhuma atividade"
                                            borderColor="border-gray-400"
                                        />
                                    </div>
                                )}
                            </div>
                        )}


                    </div>
                ) : (
                    <EmptyState
                        title="Nenhuma organização selecionada"
                        description="Selecione uma organização no menu superior para começar."
                        icon={
                            <svg className="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                            </svg>
                        }
                    />
                )}
            </div>
        </>
    );
}

function ActionListPanel({ title, items, emptyText, borderColor, showDate, showOccurrence }: {
    title: string;
    items: ActionSummary[];
    emptyText: string;
    borderColor: string;
    showDate?: boolean;
    showOccurrence?: boolean;
}) {
    return (
        <div className="border dark:border-gray-700 rounded-lg p-4 bg-gray-50 dark:bg-gray-900">
            <h4 className="font-semibold mb-3 text-gray-700 dark:text-gray-300">{title}</h4>
            <ul className="space-y-2">
                {items.length === 0 ? (
                    <li className="text-sm text-gray-500 dark:text-gray-400">{emptyText}</li>
                ) : (
                    items.map((action) => (
                        <li key={action.id} className={`text-sm bg-white dark:bg-gray-800 p-2 rounded shadow-sm border-l-4 ${borderColor}`}>
                            <Link href={`/actions/${action.id}`} className="hover:underline font-medium text-gray-800 dark:text-gray-200">{action.title}</Link>

                            {showDate && action.due_date_local && (
                                <span className="block text-xs text-gray-500 dark:text-gray-400 mt-1">
                                    <span className="font-medium">Prazo:</span> {formatDueDate(action.due_date_local)}
                                </span>
                            )}

                            {showOccurrence && action.occurrences && action.occurrences.length > 0 && (
                                <div className="text-xs text-gray-500 dark:text-gray-400 mt-1 space-y-0.5">
                                    <span className="font-medium">Agenda:</span>
                                    {formatGroupedOccurrences(action.occurrences).map((g, idx) => (
                                        <div key={idx}>{g.dateShort} · {g.times}</div>
                                    ))}
                                </div>
                            )}
                        </li>
                    ))
                )}
            </ul>
        </div>
    );
}

Dashboard.layout = (page: React.ReactNode) => <AppLayout>{page}</AppLayout>;
