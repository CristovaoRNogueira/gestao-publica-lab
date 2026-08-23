import React, { useState } from 'react';
import { formatGroupedOccurrencesShow, formatDueDate, getAppTimezone } from '../../../utils/date';

import { AppLayout } from '@/layouts/AppLayout';
import { Head, Link, useForm, router } from '@inertiajs/react';

interface Participant {
    id: number;
    name: string;
}

interface Attachment {
    id: number;
    original_name: string;
    description: string | null;
    mime_type: string;
}

interface HistoryEntry {
    id: number;
    action_type: string;
    description: string | null;
    created_at: string;
    user?: { id: number; name: string } | null;
}

interface ActionData {
    id: number;
    title: string;
    description: string | null;
    status: string;
    priority: string;
    due_date: string | null;
    organization_unit?: { id: number; name: string } | null;
    responsible?: { id: number; name: string } | null;
    participants: Participant[];
    attachments: Attachment[];
    histories: HistoryEntry[];
    process?: { id: number; protocol?: string; status?: string; organization_unit?: { name: string } } | null;
}

interface ShowProps {
    action: ActionData & { occurrences: Array<{ id: number; start_at: string; end_at: string | null; all_day: boolean }> };
    canEdit: boolean;
    canDelete: boolean;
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

const historyLabels: Record<string, string> = {
    created: 'Ação criada',
    updated: 'Ação atualizada',
    attachment_added: 'Anexo adicionado',
    status_changed: 'Status alterado',
};

export default function Show({ action, canEdit, canDelete }: ShowProps) {
    const attachmentForm = useForm<{
        file: File | null;
        description: string;
    }>({
        file: null,
        description: '',
    });


    const [previewImage, setPreviewImage] = useState<{ url: string, name: string, index: number } | null>(null);

    const submitAttachment = (e: React.FormEvent) => {
        e.preventDefault();
        if (!attachmentForm.data.file) return;

        const formData = new FormData();
        formData.append('file', attachmentForm.data.file);
        formData.append('description', attachmentForm.data.description);

        router.post(`/actions/${action.id}/attachments`, formData, {
            forceFormData: true,
            onSuccess: () => {
                attachmentForm.reset();
            },
        });
    };

    const handleDelete = () => {
        if (confirm('Tem certeza que deseja excluir esta ação? Esta operação não pode ser desfeita.')) {
            router.delete(`/actions/${action.id}`);
        }
    };

    const isOverdue = action.due_date && new Date(action.due_date) < new Date() && action.status !== 'completed';

    const imageMimeTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    const images = action.attachments.filter(a => imageMimeTypes.includes(a.mime_type));

    const openPreview = (attachment: Attachment, index: number) => {
        setPreviewImage({
            url: `/actions/${action.id}/attachments/${attachment.id}/view`,
            name: attachment.original_name,
            index
        });
    };

    const nextImage = () => {
        if (!previewImage || images.length === 0) return;
        const nextIndex = (previewImage.index + 1) % images.length;
        openPreview(images[nextIndex], nextIndex);
    };

    const prevImage = () => {
        if (!previewImage || images.length === 0) return;
        const prevIndex = (previewImage.index - 1 + images.length) % images.length;
        openPreview(images[prevIndex], prevIndex);
    };

    const handleKeyDown = (e: React.KeyboardEvent) => {
        if (e.key === 'Escape') setPreviewImage(null);
        if (e.key === 'ArrowRight') nextImage();
        if (e.key === 'ArrowLeft') prevImage();
    };

    return (
        <>
            <Head title={`Ação: ${action.title}`} />

            {/* Modal de Preview de Imagem */}
            {previewImage && (
                <div
                    className="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-90 p-4 outline-none"
                    tabIndex={-1}
                    onKeyDown={handleKeyDown}
                    onClick={() => setPreviewImage(null)}
                    autoFocus
                >
                    <div className="relative max-w-7xl max-h-screen flex flex-col items-center" onClick={e => e.stopPropagation()}>
                        <div className="absolute top-4 right-4 flex gap-4">
                            <a href={previewImage.url.replace('/view', '/download')} className="text-white hover:text-gray-300" title="Baixar">
                                <svg className="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                            </a>
                            <button onClick={() => setPreviewImage(null)} className="text-white hover:text-gray-300">
                                <svg className="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>

                        {images.length > 1 && (
                            <>
                                <button onClick={prevImage} className="absolute left-4 top-1/2 transform -translate-y-1/2 text-white hover:text-gray-300 bg-black bg-opacity-50 rounded-full p-2">
                                    <svg className="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M15 19l-7-7 7-7"/></svg>
                                </button>
                                <button onClick={nextImage} className="absolute right-4 top-1/2 transform -translate-y-1/2 text-white hover:text-gray-300 bg-black bg-opacity-50 rounded-full p-2">
                                    <svg className="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M9 5l7 7-7 7"/></svg>
                                </button>
                            </>
                        )}

                        <img src={previewImage.url} alt={previewImage.name} className="max-h-[85vh] max-w-full object-contain" />

                        <div className="text-white text-center mt-4 text-sm">
                            <p>{previewImage.name}</p>
                            {images.length > 1 && <p className="text-gray-400 mt-1">{previewImage.index + 1} de {images.length}</p>}
                        </div>
                    </div>
                </div>
            )}

            <div className="max-w-6xl mx-auto pb-12 space-y-6">
                {/* CABEÇALHO */}
                <div>
                    <Link href="/actions" className="text-sm text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-300 mb-2 inline-block">
                        &larr; Voltar para Ações / Atividades
                    </Link>
                    <div className="flex flex-col md:flex-row md:items-start justify-between gap-4">
                        <div>
                            <h1 className="text-3xl font-bold text-gray-900 dark:text-white mb-3">{action.title}</h1>
                            <div className="flex flex-wrap gap-2 items-center">
                                <span className={`px-3 py-1 rounded-full text-sm font-medium ${statusColors[action.status] || 'bg-gray-100 text-gray-800'}`}>
                                    {statusLabels[action.status] || action.status}
                                </span>
                                <span className={`px-3 py-1 rounded-full text-sm font-medium ${priorityColors[action.priority] || 'bg-gray-100 text-gray-800'}`}>
                                    {priorityLabels[action.priority] || action.priority}
                                </span>
                                {isOverdue && (
                                    <span className="px-3 py-1 rounded-full text-sm font-medium bg-red-100 text-red-800 border border-red-200">
                                        Atrasada
                                    </span>
                                )}
                            </div>
                        </div>

                        <div className="flex gap-2 shrink-0">
                            {canEdit && (
                                <Link href={`/actions/${action.id}/edit`} className="px-4 py-2 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-md hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors text-sm font-medium shadow-sm">
                                    Editar
                                </Link>
                            )}
                            {canDelete && (
                                <button onClick={handleDelete} className="px-4 py-2 bg-white dark:bg-gray-800 border border-red-300 text-red-600 dark:text-red-400 rounded-md hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors text-sm font-medium shadow-sm">
                                    Excluir
                                </button>
                            )}
                        </div>
                    </div>
                </div>

                <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    {/* COLUNA ESQUERDA (Principal) */}
                    <div className="lg:col-span-2 space-y-6">
                        {/* PAINEL PRINCIPAL (Descrição) */}
                        <div className="bg-white dark:bg-gray-800 shadow-sm rounded-lg p-6 border border-gray-100 dark:border-gray-700">
                            <h2 className="text-lg font-semibold text-gray-900 dark:text-white mb-4 border-b border-gray-200 dark:border-gray-700 pb-2">Descrição</h2>
                            {action.description ? (
                                <div className="max-h-[300px] overflow-y-auto pr-2 rounded-md border border-transparent hover:border-gray-100 dark:hover:border-gray-700 transition-colors custom-scrollbar">
                                    <div className="prose dark:prose-invert max-w-none text-gray-700 dark:text-gray-300 whitespace-pre-wrap">
                                        {action.description}
                                    </div>
                                </div>
                            ) : (
                                <p className="text-gray-500 italic">Nenhuma descrição fornecida.</p>
                            )}
                        </div>


                        {/* AGENDA DA ATIVIDADE */}
                        {action.occurrences && action.occurrences.length > 0 && (
                            <div className="bg-white dark:bg-gray-800 shadow-sm rounded-lg p-6 border border-gray-100 dark:border-gray-700">
                                <h2 className="text-lg font-semibold text-gray-900 dark:text-white mb-4 border-b border-gray-200 dark:border-gray-700 pb-2">Agenda da Atividade</h2>
                                <div className="space-y-4">
                                    {formatGroupedOccurrencesShow(action.occurrences).map((grp, idx) => (
                                        <div key={idx} className="flex items-center gap-4 bg-gray-50 dark:bg-gray-900/50 p-3 rounded-lg border border-gray-100 dark:border-gray-800">
                                            <div className="flex flex-col items-center justify-center w-14 h-14 bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 shrink-0 text-primary-600 dark:text-primary-400">
                                                <span className="text-xs font-semibold uppercase">{grp.monthShort}</span>
                                                <span className="text-2xl font-bold leading-none">{grp.day}</span>
                                            </div>
                                            <div>
                                                <p className="text-base font-medium text-gray-900 dark:text-white capitalize">
                                                    {grp.date}
                                                </p>
                                                <p className="text-sm text-gray-600 dark:text-gray-400 mt-1 flex items-center gap-1.5">
                                                    <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                                    <span>{grp.time}</span>
                                                </p>
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            </div>
                        )}

                        {/* ANEXOS */}
                        <div className="bg-white dark:bg-gray-800 shadow-sm rounded-lg p-6 border border-gray-100 dark:border-gray-700">
                            <div className="flex justify-between items-center mb-4 border-b border-gray-200 dark:border-gray-700 pb-2">
                                <h2 className="text-lg font-semibold text-gray-900 dark:text-white">Anexos</h2>
                            </div>

                            {action.attachments.length === 0 ? (
                                <div className="text-center py-6 bg-gray-50 dark:bg-gray-900/50 rounded-lg border border-dashed border-gray-300 dark:border-gray-700">
                                    <p className="text-gray-500">Nenhum anexo adicionado.</p>
                                </div>
                            ) : (
                                <div className="space-y-6">
                                    {/* Imagens (Galeria) */}
                                    {images.length > 0 && (
                                        <div>
                                            <h3 className="text-sm font-medium text-gray-700 dark:text-gray-300 mb-3">Imagens</h3>
                                            <div className="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
                                                {images.map((attachment, index) => (
                                                    <div key={attachment.id} className="relative group rounded-lg overflow-hidden border border-gray-200 dark:border-gray-700 aspect-square bg-gray-100 dark:bg-gray-900 cursor-pointer" onClick={() => openPreview(attachment, index)}>
                                                        <img
                                                            src={`/actions/${action.id}/attachments/${attachment.id}/view`}
                                                            alt={attachment.original_name}
                                                            className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                                                        />
                                                        <div className="absolute inset-0 bg-black bg-opacity-0 group-hover:bg-opacity-40 transition-all flex items-center justify-center opacity-0 group-hover:opacity-100">
                                                            <span className="text-white bg-black bg-opacity-50 px-3 py-1 rounded-full text-sm">Visualizar</span>
                                                        </div>
                                                        <div className="absolute bottom-0 inset-x-0 bg-gradient-to-t from-black/80 to-transparent p-2 text-white text-xs truncate">
                                                            {attachment.original_name}
                                                        </div>
                                                    </div>
                                                ))}
                                            </div>
                                        </div>
                                    )}

                                    {/* Outros Documentos (PDFs, DOCs) */}
                                    {action.attachments.filter(a => !imageMimeTypes.includes(a.mime_type)).length > 0 && (
                                        <div>
                                            <h3 className="text-sm font-medium text-gray-700 dark:text-gray-300 mb-3">Documentos</h3>
                                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                                {action.attachments.filter(a => !imageMimeTypes.includes(a.mime_type)).map(attachment => (
                                                    <div key={attachment.id} className="flex items-center p-3 border border-gray-200 dark:border-gray-700 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors">
                                                        <div className="w-10 h-10 shrink-0 bg-gray-100 dark:bg-gray-700 rounded-lg flex items-center justify-center mr-3">
                                                            {attachment.mime_type.includes('pdf') ? (
                                                                <span className="text-red-500 font-bold text-xs">PDF</span>
                                                            ) : (
                                                                <svg className="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                                            )}
                                                        </div>
                                                        <div className="flex-1 min-w-0 mr-3">
                                                            <p className="text-sm font-medium text-gray-900 dark:text-white truncate" title={attachment.original_name}>{attachment.original_name}</p>
                                                            {attachment.description && <p className="text-xs text-gray-500 truncate">{attachment.description}</p>}
                                                        </div>
                                                        <div className="flex gap-1 shrink-0">
                                                            {attachment.mime_type.includes('pdf') && (
                                                                <a href={`/actions/${action.id}/attachments/${attachment.id}/view`} target="_blank" rel="noreferrer" className="p-1.5 text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-900/30 rounded" title="Visualizar em nova aba">
                                                                    <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                                                                </a>
                                                            )}
                                                            <a href={`/actions/${action.id}/attachments/${attachment.id}/download`} className="p-1.5 text-gray-600 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-gray-700 rounded" title="Baixar">
                                                                <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                                            </a>
                                                        </div>
                                                    </div>
                                                ))}
                                            </div>
                                        </div>
                                    )}
                                </div>
                            )}

                            {/* Formulário de Novo Anexo */}
                            {canEdit && (
                                <div className="mt-6 pt-6 border-t border-gray-200 dark:border-gray-700">
                                    <h3 className="text-sm font-medium text-gray-700 dark:text-gray-300 mb-3">Adicionar Anexo</h3>
                                    <form onSubmit={submitAttachment} className="flex flex-col sm:flex-row gap-3">
                                        <div className="flex-1">
                                            <input type="file" onChange={e => attachmentForm.setData('file', e.target.files?.[0] || null)} className="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-medium file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 dark:file:bg-blue-900/30 dark:file:text-blue-400" />
                                        </div>
                                        <div className="flex-1">
                                            <input type="text" value={attachmentForm.data.description} onChange={e => attachmentForm.setData('description', e.target.value)} placeholder="Descrição (opcional)" className="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 shadow-sm text-sm py-2 px-3 focus:ring-blue-500 focus:border-blue-500" />
                                        </div>
                                        <button type="submit" disabled={!attachmentForm.data.file || attachmentForm.processing} className="px-4 py-2 bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-md hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors text-sm font-medium whitespace-nowrap disabled:opacity-50 border border-gray-300 dark:border-gray-600">
                                            Enviar Arquivo
                                        </button>
                                    </form>
                                    {attachmentForm.errors.file && <p className="text-red-500 text-xs mt-1">{attachmentForm.errors.file}</p>}
                                </div>
                            )}
                        </div>
                    </div>

                    {/* COLUNA DIREITA (Sidebar) */}
                    <div className="space-y-6">
                        {/* INFORMAÇÕES */}
                        <div className="bg-white dark:bg-gray-800 shadow-sm rounded-lg p-6 border border-gray-100 dark:border-gray-700">
                            <h2 className="text-lg font-semibold text-gray-900 dark:text-white mb-4 border-b border-gray-200 dark:border-gray-700 pb-2">Detalhes</h2>
                            <dl className="space-y-4 text-sm">
                                <div>
                                    <dt className="text-gray-500 dark:text-gray-400">Unidade Organizacional</dt>
                                    <dd className="font-medium text-gray-900 dark:text-white mt-1">{action.organization_unit?.name || 'N/A'}</dd>
                                </div>
                                <div>
                                    <dt className="text-gray-500 dark:text-gray-400">Responsável</dt>
                                    <dd className="font-medium text-gray-900 dark:text-white mt-1">{action.responsible?.name || 'Não atribuído'}</dd>
                                </div>

                                <div>
                                    <dt className="text-gray-500 dark:text-gray-400">Prazo Final</dt>
                                    <dd className={`font-medium mt-1 ${isOverdue ? 'text-red-600 dark:text-red-400' : 'text-gray-900 dark:text-white'}`}>
                                        {action.due_date ? formatDueDate(action.due_date) : 'Sem prazo definido'}
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-gray-500 dark:text-gray-400 mb-1">Participantes ({action.participants.length})</dt>
                                    <dd>
                                        {action.participants.length > 0 ? (
                                            <div className="flex flex-wrap gap-1">
                                                {action.participants.map(p => (
                                                    <span key={p.id} className="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300">
                                                        {p.name}
                                                    </span>
                                                ))}
                                            </div>
                                        ) : (
                                            <span className="text-gray-400 italic">Nenhum</span>
                                        )}
                                    </dd>
                                </div>
                            </dl>
                        </div>

                        {/* PROCESSO VINCULADO */}
                        <div className="bg-white dark:bg-gray-800 shadow-sm rounded-lg p-6 border border-gray-100 dark:border-gray-700">
                            <h2 className="text-lg font-semibold text-gray-900 dark:text-white mb-4 border-b border-gray-200 dark:border-gray-700 pb-2">Processo Vinculado</h2>

                            {action.process ? (
                                <div className="space-y-4">
                                    <div className="flex items-center justify-between">
                                        <p className="text-sm text-gray-500 dark:text-gray-400">Protocolo</p>
                                        <p className="font-semibold text-gray-900 dark:text-white bg-gray-100 dark:bg-gray-700 px-2 py-0.5 rounded text-sm">{action.process.protocol}</p>
                                    </div>

                                    <div>
                                        <p className="text-sm text-gray-500 dark:text-gray-400">Assunto</p>
                                        <p className="font-medium text-gray-900 dark:text-white text-sm mt-1">{action.title}</p>
                                    </div>

                                    <div className="flex items-center justify-between">
                                        <p className="text-sm text-gray-500 dark:text-gray-400">Status</p>
                                        <p className={`text-sm font-medium ${action.process.status === 'completed' ? 'text-green-600' : action.process.status === 'in_progress' ? 'text-blue-600' : 'text-yellow-600'}`}>
                                            {action.process.status === 'open' ? 'Aberto' : action.process.status === 'in_progress' ? 'Em Andamento' : action.process.status === 'completed' ? 'Concluído' : action.process.status}
                                        </p>
                                    </div>

                                    <div>
                                        <p className="text-sm text-gray-500 dark:text-gray-400">Unidade atual</p>
                                        <p className="font-medium text-gray-900 dark:text-white text-sm mt-1">{action.process.organization_unit?.name || action.organization_unit?.name}</p>
                                    </div>

                                    <div className="pt-2">
                                        <Link href={`/processes/${action.process.id}`} className="block w-full text-center px-4 py-2 bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 hover:bg-blue-100 dark:hover:bg-blue-900/50 rounded-md transition-colors text-sm font-medium">
                                            Ver Processo &rarr;
                                        </Link>
                                    </div>
                                </div>
                            ) : (
                                <div className="text-center py-6 px-4 bg-gray-50 dark:bg-gray-900/50 rounded-lg border border-dashed border-gray-200 dark:border-gray-700">
                                    <svg className="mx-auto h-8 w-8 text-gray-400 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                    <p className="text-gray-500 dark:text-gray-400 text-sm mb-4">Esta ação ainda não possui processo vinculado.</p>
                                    {canEdit && (
                                        <Link href={`/processes/create?action_id=${action.id}`} className="inline-block px-4 py-2 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-md hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors text-sm font-medium shadow-sm">
                                            Iniciar Processo
                                        </Link>
                                    )}
                                </div>
                            )}
                        </div>

                        {/* HISTÓRICO (Timeline) */}
                        <div className="bg-white dark:bg-gray-800 shadow-sm rounded-lg p-6 border border-gray-100 dark:border-gray-700">
                            <h2 className="text-lg font-semibold text-gray-900 dark:text-white mb-4 border-b border-gray-200 dark:border-gray-700 pb-2">Histórico</h2>

                            <div className="relative border-l border-gray-200 dark:border-gray-700 ml-3 space-y-6 mt-4">
                                {action.histories.map((entry, idx) => (
                                    <div key={entry.id} className="relative pl-6">
                                        <div className="absolute w-3 h-3 bg-gray-300 dark:bg-gray-600 rounded-full -left-1.5 top-1.5 border-2 border-white dark:border-gray-800"></div>
                                        <div className="text-xs text-gray-500 dark:text-gray-400 mb-0.5 font-medium">
                                            {new Date(entry.created_at).toLocaleString('pt-BR', { dateStyle: 'short', timeStyle: 'short' })}
                                            {entry.user && <span className="ml-2">— {entry.user.name}</span>}
                                        </div>
                                        <div className="text-sm font-medium text-gray-900 dark:text-white">
                                            {historyLabels[entry.action_type] || entry.action_type}
                                        </div>
                                        {entry.description && (
                                            <div className="text-sm text-gray-600 dark:text-gray-300 mt-1">
                                                {entry.description}
                                            </div>
                                        )}
                                    </div>
                                ))}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </>
    );
}

Show.layout = (page: React.ReactNode) => <AppLayout>{page}</AppLayout>;
