import React from 'react';
import { AppLayout } from '@/layouts/AppLayout';
import { Head, useForm, Link } from '@inertiajs/react';
import { ActionOccurrencesForm } from '@/components/Operations/ActionOccurrencesForm';

interface Unit {
    id: number;
    name: string;
}

interface UserOption {
    id: number;
    name: string;
}

interface Action {
    id: number;
    title: string;
    description: string | null;
    organization_unit_id: number;
    user_id: number | null;
    priority: string;
    due_date: string | null;
    status: string;
    participants: { id: number }[];
    occurrences?: Array<{ id?: number; start_at: string; end_at: string | null; all_day: boolean }>;
}

interface EditProps {
    action: Action;
    units: Unit[];
    users: UserOption[];
}

export default function Edit({ action, units, users }: EditProps) {
    const { data, setData, put, processing, errors } = useForm({
        title: action.title,
        description: action.description || '',
        organization_unit_id: action.organization_unit_id.toString(),
        user_id: action.user_id ? action.user_id.toString() : '',
        priority: action.priority,
        due_date: (action as any).due_date_local || '',
        status: action.status,
        participants: action.participants.map(p => p.id.toString()),
        occurrences: action.occurrences
            ? action.occurrences.map((o: any) => ({
                id: o.id,
                start_at: o.start_at_local || '',
                end_at: o.end_at_local || '',
                all_day: o.all_day
            }))
            : [] as Array<{ id?: number; start_at: string; end_at: string; all_day: boolean }>
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        put(`/actions/${action.id}`);
    };

    const toggleParticipant = (userId: string) => {
        const selected = data.participants.includes(userId)
            ? data.participants.filter(id => id !== userId)
            : [...data.participants, userId];
        setData('participants', selected);
    };

    const addOccurrence = (dateStr: string) => {
        setData('occurrences', [...data.occurrences, { start_at: dateStr, end_at: '', all_day: false }]);
    };

    const removeOccurrence = (index: number) => {
        const updated = [...data.occurrences];
        updated.splice(index, 1);
        setData('occurrences', updated);
    };

    const updateOccurrence = (index: number, updates: any) => {
        const updated = [...data.occurrences];
        updated[index] = { ...updated[index], ...updates };

        if (updates.all_day === true) {
            if (updated[index].start_at && updated[index].start_at.includes('T')) {
                updated[index].start_at = updated[index].start_at.split('T')[0];
            }
            if (updated[index].end_at && updated[index].end_at.includes('T')) {
                updated[index].end_at = updated[index].end_at.split('T')[0];
            }
        }

        setData('occurrences', updated);
    };

    return (
        <>
            <Head title={`Editar Ação: ${action.title}`} />
            <div className="max-w-4xl mx-auto pb-12">
                <div className="mb-6">
                    <Link href={`/actions/${action.id}`} className="text-sm text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-300 mb-2 inline-block">
                        &larr; Voltar para Detalhes da Ação
                    </Link>
                    <h1 className="text-3xl font-bold text-gray-900 dark:text-white">Editar Ação</h1>
                    <p className="text-gray-600 dark:text-gray-400 mt-1">Modifique os dados da atividade abaixo.</p>
                </div>

                <form onSubmit={submit} className="space-y-6">
                    {/* CARD 1 — Informações principais */}
                    <div className="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6 border border-gray-100 dark:border-gray-700">
                        <h2 className="text-lg font-semibold text-gray-900 dark:text-white mb-4">Informações Principais</h2>

                        <div className="space-y-4">
                            <div>
                                <label className="block text-gray-700 dark:text-gray-300 text-sm font-medium mb-1">Título *</label>
                                <input type="text" value={data.title} onChange={e => setData('title', e.target.value)} required placeholder="Ex: Elaborar relatório trimestral" className="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm py-2 px-3" />
                                {errors.title && <p className="text-red-500 text-xs mt-1">{errors.title}</p>}
                            </div>

                            <div>
                                <label className="block text-gray-700 dark:text-gray-300 text-sm font-medium mb-1">Descrição</label>
                                <div className="relative">
                                    <textarea
                                        value={data.description}
                                        onChange={e => {
                                            setData('description', e.target.value);
                                            e.target.style.height = 'auto';
                                            e.target.style.height = (e.target.scrollHeight) + 'px';
                                        }}
                                        rows={5}
                                        placeholder="Descreva detalhadamente o contexto, os objetivos e as orientações necessárias para a execução desta atividade..."
                                        className="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm py-3 px-4 resize-none overflow-hidden min-h-[120px]"
                                    ></textarea>
                                    <div className="absolute bottom-3 right-3 text-xs text-gray-400 pointer-events-none flex items-center gap-1">
                                        <svg className="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M4 6h16M4 12h16M4 18h7"/></svg>
                                        Suporta texto longo
                                    </div>
                                </div>
                                {errors.description && <p className="text-red-500 text-xs mt-1">{errors.description}</p>}
                            </div>
                        </div>
                    </div>

                    {/* CARD 2 — Planejamento */}
                    <div className="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6 border border-gray-100 dark:border-gray-700">
                        <h2 className="text-lg font-semibold text-gray-900 dark:text-white mb-4">Planejamento</h2>

                        <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label className="block text-gray-700 dark:text-gray-300 text-sm font-medium mb-1">Unidade Organizacional *</label>
                                <select value={data.organization_unit_id} onChange={e => setData('organization_unit_id', e.target.value)} required className="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm py-2 px-3">
                                    <option value="">Selecione...</option>
                                    {units.map(u => <option key={u.id} value={u.id}>{u.name}</option>)}
                                </select>
                                {errors.organization_unit_id && <p className="text-red-500 text-xs mt-1">{errors.organization_unit_id}</p>}
                            </div>

                            <div>
                                <label className="block text-gray-700 dark:text-gray-300 text-sm font-medium mb-1">Prioridade *</label>
                                <select value={data.priority} onChange={e => setData('priority', e.target.value)} required className="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm py-2 px-3">
                                    <option value="low">Baixa</option>
                                    <option value="medium">Média</option>
                                    <option value="high">Alta</option>
                                </select>
                                {errors.priority && <p className="text-red-500 text-xs mt-1">{errors.priority}</p>}
                            </div>

                            <div>
                                <label className="block text-gray-700 dark:text-gray-300 text-sm font-medium mb-1">Status *</label>
                                <select value={data.status} onChange={e => setData('status', e.target.value)} required className="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm py-2 px-3">
                                    <option value="open">Pendente</option>
                                    <option value="in_progress">Em Andamento</option>
                                    <option value="completed">Concluída</option>
                                </select>
                                {errors.status && <p className="text-red-500 text-xs mt-1">{errors.status}</p>}
                            </div>

                            <div>
                                <label className="block text-gray-700 dark:text-gray-300 text-sm font-medium mb-1">Responsável</label>
                                <select value={data.user_id} onChange={e => setData('user_id', e.target.value)} className="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm py-2 px-3">
                                    <option value="">Selecione...</option>
                                    {users.map(u => <option key={u.id} value={u.id}>{u.name}</option>)}
                                </select>
                                {errors.user_id && <p className="text-red-500 text-xs mt-1">{errors.user_id}</p>}
                            </div>

                            <div className="md:col-span-2">
                                <label className="block text-gray-700 dark:text-gray-300 text-sm font-medium mb-1">Prazo Final</label>
                                <input type="date" value={data.due_date} onChange={e => setData('due_date', e.target.value)} className="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm py-2 px-3" />
                                {errors.due_date && <p className="text-red-500 text-xs mt-1">{errors.due_date}</p>}
                            </div>
                        </div>
                    </div>

                    {/* CARD 2.5 — Agenda da Atividade */}
                    <ActionOccurrencesForm
                        occurrences={data.occurrences}
                        updateOccurrence={updateOccurrence}
                        removeOccurrence={removeOccurrence}
                        addOccurrence={addOccurrence}
                        errors={errors}
                    />

                    {/* CARD 3 — Participantes */}
                    <div className="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6 border border-gray-100 dark:border-gray-700">
                        <h2 className="text-lg font-semibold text-gray-900 dark:text-white mb-2">Participantes</h2>
                        <p className="text-sm text-gray-500 dark:text-gray-400 mb-4">Selecione os membros que colaborarão nesta atividade.</p>

                        <div className="max-h-60 overflow-y-auto border border-gray-200 dark:border-gray-700 rounded-md p-2 bg-gray-50 dark:bg-gray-900">
                            {users.length === 0 ? (
                                <p className="text-sm text-gray-500 p-2">Nenhum usuário disponível.</p>
                            ) : (
                                <div className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2">
                                    {users.map(u => (
                                        <label key={u.id} className={`flex items-center p-2 rounded-md cursor-pointer border transition-colors ${data.participants.includes(u.id.toString()) ? 'border-blue-500 bg-blue-50 dark:bg-blue-900/30' : 'border-transparent hover:bg-gray-100 dark:hover:bg-gray-800'}`}>
                                            <input
                                                type="checkbox"
                                                className="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50 mr-3"
                                                checked={data.participants.includes(u.id.toString())}
                                                onChange={() => toggleParticipant(u.id.toString())}
                                            />
                                            <span className="text-sm text-gray-700 dark:text-gray-300 truncate">{u.name}</span>
                                        </label>
                                    ))}
                                </div>
                            )}
                        </div>
                        {errors.participants && <p className="text-red-500 text-xs mt-1">{errors.participants}</p>}
                    </div>

                    {/* Rodapé */}
                    <div className="flex justify-end gap-3 items-center pt-4 border-t border-gray-200 dark:border-gray-700">
                        <Link href={`/actions/${action.id}`} className="px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 hover:text-gray-900 dark:hover:text-white transition-colors">
                            Cancelar
                        </Link>
                        <button type="submit" disabled={processing} className="px-6 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition-colors shadow-sm disabled:opacity-50">
                            Salvar Alterações
                        </button>
                    </div>
                </form>
            </div>
        </>
    );
}

Edit.layout = (page: React.ReactNode) => <AppLayout>{page}</AppLayout>;
