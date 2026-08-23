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

interface CreateProps {
    units: Unit[];
    users: UserOption[];
}

export default function Create({ units, users }: CreateProps) {
    const { data, setData, post, processing, errors } = useForm<{
        title: string;
        description: string;
        organization_unit_id: string;
        user_id: string;
        priority: string;
        due_date: string;
        participants: string[];
        occurrences: Array<{ start_at: string; end_at: string; all_day: boolean }>;
    }>({
        title: '',
        description: '',
        organization_unit_id: '',
        user_id: '',
        priority: 'medium',
        due_date: '',
        participants: [],
        occurrences: [],
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        post('/actions');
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
            <Head title="Nova Ação" />
            <div className="max-w-4xl mx-auto pb-12">
                <div className="mb-6">
                    <Link href="/actions" className="text-sm text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-300 mb-2 inline-block">
                        &larr; Voltar para Ações / Atividades
                    </Link>
                    <h1 className="text-3xl font-bold text-gray-900 dark:text-white">Nova Ação</h1>
                    <p className="text-gray-600 dark:text-gray-400 mt-1">Cadastre uma atividade e defina responsáveis, prazo e contexto.</p>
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
                                <label className="block text-gray-700 dark:text-gray-300 text-sm font-medium mb-1">Responsável</label>
                                <select value={data.user_id} onChange={e => setData('user_id', e.target.value)} className="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm py-2 px-3">
                                    <option value="">Selecione...</option>
                                    {users.map(u => <option key={u.id} value={u.id}>{u.name}</option>)}
                                </select>
                                {errors.user_id && <p className="text-red-500 text-xs mt-1">{errors.user_id}</p>}
                            </div>

                            <div>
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

                    {/* CARD 4 — Anexos opcionais */}
                    <div className="bg-blue-50 dark:bg-blue-900/20 rounded-lg p-4 border border-blue-100 dark:border-blue-800 flex items-start gap-3">
                        <svg className="w-5 h-5 text-blue-500 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" /></svg>
                        <div>
                            <h3 className="text-sm font-semibold text-blue-800 dark:text-blue-300">Anexos e Documentos</h3>
                            <p className="text-sm text-blue-600 dark:text-blue-400 mt-1">Os anexos poderão ser adicionados após salvar a atividade.</p>
                        </div>
                    </div>

                    {/* Rodapé */}
                    <div className="flex justify-end gap-3 items-center pt-4 border-t border-gray-200 dark:border-gray-700">
                        <Link href="/actions" className="px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 hover:text-gray-900 dark:hover:text-white transition-colors">
                            Cancelar
                        </Link>
                        <button type="submit" disabled={processing} className="px-6 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition-colors shadow-sm disabled:opacity-50">
                            Salvar Ação
                        </button>
                    </div>
                </form>
            </div>
        </>
    );
}

Create.layout = (page: React.ReactNode) => <AppLayout>{page}</AppLayout>;
