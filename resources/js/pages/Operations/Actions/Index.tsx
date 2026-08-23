import React, { useState, useEffect } from 'react';
import { AppLayout } from '@/layouts/AppLayout';
import { Head, Link, router } from '@inertiajs/react';
import { formatOccurrence, formatGroupedOccurrences, formatDueDate } from '../../../utils/date';

interface ActionItem {
    id: number;
    title: string;
    status: string;
    priority: string;
    due_date: string | null;
    organization_unit?: { id: number; name: string } | null;
    responsible?: { id: number; name: string } | null;
    occurrences?: Array<{ id: number; start_at: string; end_at: string | null; all_day: boolean }>;
}

interface Unit {
    id: number;
    name: string;
}

interface UserOption {
    id: number;
    name: string;
}

interface PaginatedActions {
    data: ActionItem[];
    links: Array<{ url: string | null; label: string; active: boolean }>;
}

interface Filters {
    search?: string;
    status?: string;
    priority?: string;
    user_id?: string;
    organization_unit_id?: string;
    due_date?: string;
    perspective?: string;
    overdue?: string;
}

interface IndexProps {
    actions: PaginatedActions;
    filters: Filters;
    units: Unit[];
    users: UserOption[];
    isManager: boolean;
    isGlobal: boolean;
    canCreate: boolean;
}

const statusLabels: Record<string, string> = {
    open: 'Pendente',
    in_progress: 'Em Andamento',
    completed: 'Concluída',
};

const statusColors: Record<string, string> = {
    open: 'bg-yellow-100 text-yellow-800',
    in_progress: 'bg-blue-100 text-blue-800',
    completed: 'bg-green-100 text-green-800',
};

const priorityLabels: Record<string, string> = {
    low: 'Baixa',
    medium: 'Média',
    high: 'Alta',
};

const priorityColors: Record<string, string> = {
    low: 'bg-gray-100 text-gray-700',
    medium: 'bg-orange-100 text-orange-700',
    high: 'bg-red-100 text-red-700',
};

export default function Index({ actions, filters, units, users, isManager, isGlobal, canCreate }: IndexProps) {
    const [search, setSearch] = useState(filters.search || '');
    const [viewMode, setViewMode] = useState<'kanban' | 'list'>('kanban');

    // Optimistic UI state
    const [optimisticActions, setOptimisticActions] = useState<ActionItem[]>(actions.data);
    const [isDragging, setIsDragging] = useState(false);

    useEffect(() => {
        setOptimisticActions(actions.data);
    }, [actions.data]);

    const perspective = filters.perspective || 'my_actions';

    const applyFilter = (key: string, value: string) => {
        const params: Record<string, string> = { ...filters, [key]: value };
        if (!value) delete params[key];
        router.get('/actions', params, { preserveState: true, replace: true });
    };

    const handleSearch = (e: React.FormEvent) => {
        e.preventDefault();
        applyFilter('search', search);
    };

    const handleStatusChange = (actionId: number, newStatus: string) => {
        const action = optimisticActions.find(a => a.id === actionId);
        if (!action || action.status === newStatus) return;

        const oldStatus = action.status;

        // Optimistic update
        setOptimisticActions(prev => prev.map(a => a.id === actionId ? { ...a, status: newStatus } : a));

        router.patch(`/actions/${actionId}/status`, { status: newStatus }, {
            preserveScroll: true,
            preserveState: true,
            onError: () => {
                // Revert on error
                setOptimisticActions(prev => prev.map(a => a.id === actionId ? { ...a, status: oldStatus } : a));
                alert('Você não tem permissão para alterar o status desta ação ou ocorreu um erro.');
            }
        });
    };

    return (
        <>
            <Head title="Ações / Atividades" />
            <div className="max-w-7xl mx-auto pb-12">
                <div className="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-4">
                    <h1 className="text-2xl font-bold text-gray-900 dark:text-white">
                        {isGlobal ? 'Todas as Ações (Admin)' : (isManager ? 'Ações / Atividades' : 'Minhas Ações')}
                    </h1>
                    {canCreate && (
                        <Link href="/actions/create" className="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors text-sm font-medium whitespace-nowrap shadow-sm">
                            + Nova Ação
                        </Link>
                    )}
                </div>

                {/* Tabs */}
                {(!isGlobal) && (
                    <div className="flex flex-wrap gap-1 border-b border-gray-200 dark:border-gray-700 mb-6 overflow-x-auto">
                        <button
                            onClick={() => applyFilter('perspective', 'my_actions')}
                            className={`px-4 py-2 text-sm font-medium rounded-t-lg transition-colors whitespace-nowrap ${perspective === 'my_actions' ? 'text-blue-600 bg-gray-100 dark:bg-gray-800 dark:text-blue-400 border-b-2 border-blue-600' : 'text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-300'}`}
                        >
                            Minhas Ações
                        </button>
                        <button
                            onClick={() => applyFilter('perspective', 'unit_actions')}
                            className={`px-4 py-2 text-sm font-medium rounded-t-lg transition-colors whitespace-nowrap ${perspective === 'unit_actions' ? 'text-blue-600 bg-gray-100 dark:bg-gray-800 dark:text-blue-400 border-b-2 border-blue-600' : 'text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-300'}`}
                        >
                            Ações da Unidade
                        </button>
                        <button
                            onClick={() => applyFilter('perspective', 'transversal')}
                            className={`px-4 py-2 text-sm font-medium rounded-t-lg transition-colors whitespace-nowrap ${perspective === 'transversal' ? 'text-blue-600 bg-gray-100 dark:bg-gray-800 dark:text-blue-400 border-b-2 border-blue-600' : 'text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-300'}`}
                        >
                            Todas da Organização
                        </button>
                    </div>
                )}

                {/* Filters & View Toggle */}
                <div className="bg-white dark:bg-gray-800 shadow-sm rounded-lg p-4 mb-6 flex flex-row flex-wrap justify-between items-start items-center gap-4 border border-gray-100 dark:border-gray-700">
                    <form onSubmit={handleSearch} className="flex flex-row flex-wrap gap-3 flex-1 w-full">
                        <div className="flex-[1_1_250px] min-w-[200px] w-full">
                            <input
                                type="text"
                                value={search}
                                onChange={e => setSearch(e.target.value)}
                                placeholder="Buscar por título ou descrição..."
                                className="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 shadow-sm text-sm py-2 px-3 focus:border-blue-500 focus:ring-blue-500"
                            />
                        </div>
                        <select
                            value={filters.status || ''}
                            onChange={e => applyFilter('status', e.target.value)}
                            className="rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 shadow-sm text-sm py-2 px-3 focus:border-blue-500 focus:ring-blue-500"
                        >
                            <option value="">Status: Todos</option>
                            <option value="open">Pendente</option>
                            <option value="in_progress">Em Andamento</option>
                            <option value="completed">Concluída</option>
                        </select>
                        <select
                            value={filters.priority || ''}
                            onChange={e => applyFilter('priority', e.target.value)}
                            className="rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 shadow-sm text-sm py-2 px-3 focus:border-blue-500 focus:ring-blue-500"
                        >
                            <option value="">Prioridade: Todas</option>
                            <option value="low">Baixa</option>
                            <option value="medium">Média</option>
                            <option value="high">Alta</option>
                        </select>
                        <select
                            value={filters.organization_unit_id || ''}
                            onChange={e => applyFilter('organization_unit_id', e.target.value)}
                            className="rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 shadow-sm text-sm py-2 px-3 focus:border-blue-500 focus:ring-blue-500"
                        >
                            <option value="">Unidade: Todas</option>
                            {units.map(u => <option key={u.id} value={u.id}>{u.name}</option>)}
                        </select>
                        <select
                            value={filters.user_id || ''}
                            onChange={e => applyFilter('user_id', e.target.value)}
                            className="rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 shadow-sm text-sm py-2 px-3 focus:border-blue-500 focus:ring-blue-500"
                        >
                            <option value="">Responsável: Todos</option>
                            {users.map(u => <option key={u.id} value={u.id}>{u.name}</option>)}
                        </select>
                        <button type="submit" className="flex-[1_1_100px] min-w-[100px] px-4 py-2 bg-gray-600 text-white rounded-md hover:bg-gray-700 text-sm font-medium transition-colors w-full md:w-auto shadow-sm">Buscar</button>
                    </form>

                    <div className="flex bg-gray-100 dark:bg-gray-700 p-1 rounded-lg w-full md:w-auto">
                        <button
                            onClick={() => setViewMode('kanban')}
                            className={`flex-1 md:flex-none px-4 py-1.5 text-sm font-medium rounded-md transition-all ${viewMode === 'kanban' ? 'bg-white dark:bg-gray-600 text-blue-600 dark:text-blue-400 shadow-sm' : 'text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300'}`}
                        >
                            Kanban
                        </button>
                        <button
                            onClick={() => setViewMode('list')}
                            className={`flex-1 md:flex-none px-4 py-1.5 text-sm font-medium rounded-md transition-all ${viewMode === 'list' ? 'bg-white dark:bg-gray-600 text-blue-600 dark:text-blue-400 shadow-sm' : 'text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300'}`}
                        >
                            Lista
                        </button>
                    </div>
                </div>

                {/* Actions View */}
                {optimisticActions.length === 0 ? (
                    <div className="bg-white dark:bg-gray-800 shadow-sm rounded-lg p-12 text-center flex flex-col items-center justify-center border border-gray-100 dark:border-gray-700">
                        <svg className="w-16 h-16 text-gray-300 dark:text-gray-600 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" /></svg>
                        <h3 className="text-xl font-medium text-gray-900 dark:text-white">Nenhuma atividade encontrada</h3>
                        <p className="text-gray-500 dark:text-gray-400 mt-2">Ajuste os filtros ou crie uma nova atividade para começar.</p>
                    </div>
                ) : (
                    viewMode === 'list' ? (
                        <div className="space-y-3">
                            {optimisticActions.map((action) => (
                                <ActionCard key={action.id} action={action} mode="list" onStatusChange={handleStatusChange} />
                            ))}
                        </div>
                    ) : (
                        <div className="grid grid-cols-1 md:grid-cols-3 gap-6 items-start">
                            <KanbanColumn
                                title="Pendentes"
                                status="open"
                                color="bg-yellow-100 text-yellow-800 border-yellow-200 dark:bg-yellow-900/30 dark:text-yellow-300 dark:border-yellow-700/50"
                                actions={optimisticActions.filter(a => a.status === 'open')}
                                isDragging={isDragging}
                                onStatusChange={handleStatusChange}
                                setIsDragging={setIsDragging}
                            />
                            <KanbanColumn
                                title="Em Andamento"
                                status="in_progress"
                                color="bg-blue-100 text-blue-800 border-blue-200 dark:bg-blue-900/30 dark:text-blue-300 dark:border-blue-700/50"
                                actions={optimisticActions.filter(a => a.status === 'in_progress')}
                                isDragging={isDragging}
                                onStatusChange={handleStatusChange}
                                setIsDragging={setIsDragging}
                            />
                            <KanbanColumn
                                title="Concluídas"
                                status="completed"
                                color="bg-green-100 text-green-800 border-green-200 dark:bg-green-900/30 dark:text-green-300 dark:border-green-700/50"
                                actions={optimisticActions.filter(a => a.status === 'completed')}
                                isDragging={isDragging}
                                onStatusChange={handleStatusChange}
                                setIsDragging={setIsDragging}
                            />
                        </div>
                    )
                )}

                {/* Pagination */}
                {actions.links && actions.links.length > 3 && (
                    <div className="flex justify-center gap-1 mt-8">
                        {actions.links.map((link, i) => (
                            link.url ? (
                                <Link
                                    key={i}
                                    href={link.url}
                                    className={`px-3 py-1 text-sm rounded ${link.active ? 'bg-blue-600 text-white font-medium' : 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 border border-gray-200 dark:border-gray-700'}`}
                                    dangerouslySetInnerHTML={{ __html: link.label }}
                                />
                            ) : (
                                <span key={i} className="px-3 py-1 text-sm text-gray-400 border border-transparent" dangerouslySetInnerHTML={{ __html: link.label }} />
                            )
                        ))}
                    </div>
                )}
            </div>
        </>
    );
}

function KanbanColumn({ title, status, color, actions, isDragging, onStatusChange, setIsDragging }: {
    title: string;
    status: string;
    color: string;
    actions: ActionItem[];
    isDragging: boolean;
    onStatusChange: (id: number, status: string) => void;
    setIsDragging: (d: boolean) => void;
}) {
    const [isDragOver, setIsDragOver] = useState(false);

    const handleDragOver = (e: React.DragEvent) => {
        e.preventDefault();
        setIsDragOver(true);
    };

    const handleDragLeave = () => {
        setIsDragOver(false);
    };

    const handleDrop = (e: React.DragEvent) => {
        e.preventDefault();
        setIsDragOver(false);
        const actionId = e.dataTransfer.getData('actionId');
        if (actionId) {
            onStatusChange(Number(actionId), status);
        }
    };

    return (
        <div
            className={`flex flex-col h-full min-h-[300px] transition-colors rounded-lg ${isDragOver ? 'ring-2 ring-blue-500 bg-blue-50/50 dark:bg-blue-900/20' : ''}`}
            onDragOver={handleDragOver}
            onDragLeave={handleDragLeave}
            onDrop={handleDrop}
        >
            <div className={`px-4 py-3 rounded-t-lg border-b font-semibold text-sm flex justify-between items-center ${color}`}>
                <span>{title}</span>
                <span className="bg-white/60 dark:bg-black/20 text-gray-800 dark:text-white px-2 py-0.5 rounded-full text-xs">
                    {actions.length}
                </span>
            </div>
            <div className={`bg-gray-50 dark:bg-gray-800/40 p-3 rounded-b-lg flex-1 border border-t-0 border-gray-200 dark:border-gray-700 space-y-3 ${isDragging ? 'border-dashed border-gray-400 dark:border-gray-500' : ''}`}>
                {actions.length === 0 ? (
                    <div className="text-center text-sm text-gray-500 dark:text-gray-400 py-6 pointer-events-none">
                        Solte um card aqui
                    </div>
                ) : (
                    actions.map(action => (
                        <ActionCard
                            key={action.id}
                            action={action}
                            mode="kanban"
                            onStatusChange={onStatusChange}
                            onDragStart={() => setIsDragging(true)}
                            onDragEnd={() => setIsDragging(false)}
                        />
                    ))
                )}
            </div>
        </div>
    );
}

function ActionCard({ action, mode, onStatusChange, onDragStart, onDragEnd }: {
    action: ActionItem;
    mode: 'list' | 'kanban';
    onStatusChange: (id: number, status: string) => void;
    onDragStart?: () => void;
    onDragEnd?: () => void;
}) {
    const isOverdue = action.due_date && new Date(action.due_date) < new Date() && action.status !== 'completed';

    const handleDragStart = (e: React.DragEvent) => {
        e.dataTransfer.setData('actionId', action.id.toString());
        e.dataTransfer.effectAllowed = 'move';
        if (onDragStart) onDragStart();
    };

    const handleCardClick = (e: React.MouseEvent) => {
        if ((e.target as HTMLElement).tagName.toLowerCase() === 'select') {
            return;
        }
        router.visit(`/actions/${action.id}`);
    };

    return (
        <div
            onClick={handleCardClick}
            draggable={mode === 'kanban'}
            onDragStart={handleDragStart}
            onDragEnd={onDragEnd}
            className={`block bg-white dark:bg-gray-800 shadow-sm rounded-lg p-4 hover:shadow-md transition-all border-l-4 cursor-pointer ${isOverdue ? 'border-red-500' : 'border-transparent hover:border-blue-500'} ${mode === 'kanban' ? 'active:cursor-grabbing hover:-translate-y-0.5' : ''}`}
        >
            <div className={`flex ${mode === 'list' ? 'flex-col sm:flex-row justify-between items-start gap-2' : 'flex-col gap-3'}`}>
                <div className="flex-1 min-w-0 w-full">
                    <div className="flex justify-between items-start gap-2 mb-2">
                        <h3 className="text-base font-semibold text-gray-900 dark:text-white truncate" title={action.title}>{action.title}</h3>
                        {mode === 'kanban' && (
                            <span className={`px-2 py-0.5 text-[10px] font-bold uppercase rounded-full whitespace-nowrap ${priorityColors[action.priority] || 'bg-gray-100 text-gray-700'}`}>
                                {priorityLabels[action.priority]?.charAt(0) || action.priority}
                            </span>
                        )}
                    </div>

                    <div className={`flex flex-wrap gap-2 text-xs text-gray-500 dark:text-gray-400 ${mode === 'kanban' ? 'flex-col gap-1' : 'mt-2'}`}>
                        {action.organization_unit?.name && (
                            <span className="flex items-center gap-1 truncate" title={action.organization_unit.name}>
                                📁 <span className="truncate">{action.organization_unit.name}</span>
                            </span>
                        )}
                        <span className="flex items-center gap-1 truncate" title={action.responsible?.name || 'Sem responsável'}>
                            👤 <span className="truncate">{action.responsible?.name || 'Sem responsável'}</span>
                        </span>
                        {action.due_date && (
                            <span className={`flex items-center gap-1 ${isOverdue ? 'text-red-600 dark:text-red-400 font-medium bg-red-50 dark:bg-red-900/20 px-1.5 py-0.5 rounded' : ''}`}>
                                📅 {formatDueDate(action.due_date)} {isOverdue && '(Atrasada)'}
                            </span>
                        )}
                        {action.occurrences && action.occurrences.length > 0 && (
                            <div className="flex flex-col gap-1 mt-1 text-xs">
                                {(() => {
                                    const grouped = formatGroupedOccurrences(action.occurrences);
                                    return (
                                        <>
                                            {grouped.slice(0, 2).map((g, i) => (
                                                <div key={i}>
                                                    <div className="text-gray-700 dark:text-gray-300 font-medium">📅 {g.dateFull}</div>
                                                    <div className="text-gray-500 dark:text-gray-400 ml-4">⏰ {g.times}</div>
                                                </div>
                                            ))}
                                            {grouped.length > 2 && (
                                                <div className="text-gray-400 ml-4 italic mt-0.5">
                                                    + {grouped.length - 2} {grouped.length - 2 === 1 ? 'dia' : 'dias'}
                                                </div>
                                            )}
                                        </>
                                    );
                                })()}
                            </div>
                        )}
                    </div>
                </div>

                {mode === 'list' && (
                    <div className="flex items-center gap-3 flex-shrink-0 mt-3 sm:mt-0 w-full sm:w-auto">
                        <select
                            value={action.status}
                            onChange={(e) => onStatusChange(action.id, e.target.value)}
                            onClick={e => e.stopPropagation()}
                            className="text-xs rounded border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 py-1 pl-2 pr-6 focus:ring-blue-500 focus:border-blue-500 shadow-sm"
                        >
                            <option value="open">Pendente</option>
                            <option value="in_progress">Em Andamento</option>
                            <option value="completed">Concluída</option>
                        </select>
                        <span className={`hidden sm:inline-block px-2 py-1 text-xs font-medium rounded-full ${priorityColors[action.priority] || 'bg-gray-100 text-gray-700'}`}>
                            {priorityLabels[action.priority] || action.priority}
                        </span>
                    </div>
                )}

                {/* Mobile explicit action for Kanban mode */}
                {mode === 'kanban' && (
                    <div className="mt-2 pt-2 border-t border-gray-100 dark:border-gray-700 flex justify-between items-center md:hidden">
                        <span className="text-[10px] text-gray-400 uppercase font-medium">Status</span>
                        <select
                            value={action.status}
                            onChange={(e) => onStatusChange(action.id, e.target.value)}
                            onClick={e => e.stopPropagation()}
                            className="text-[11px] rounded border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 py-0.5 pl-2 pr-6 focus:ring-blue-500 focus:border-blue-500"
                        >
                            <option value="open">Pendente</option>
                            <option value="in_progress">Em Andamento</option>
                            <option value="completed">Concluída</option>
                        </select>
                    </div>
                )}
            </div>
        </div>
    );
}

Index.layout = (page: React.ReactNode) => <AppLayout>{page}</AppLayout>;
