import React, { useState } from 'react';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { PlatformLayout } from '@/layouts/PlatformLayout';
import { AppLayout } from '@/layouts/AppLayout';

interface PageProps {
    links: any[];
    availableRoles: any[];
    availableUnits: any[];
}

export default function Index({ links, availableRoles, availableUnits }: PageProps) {
    const { auth } = usePage<any>().props;
    const tomorrow = new Date();
    tomorrow.setDate(tomorrow.getDate() + 1);
    const defaultExpiresAt = tomorrow.toISOString().split('T')[0];

    const { post, patch, delete: destroy, processing, data, setData, reset, errors } = useForm({
        role_id: '',
        organization_unit_id: '',
        expires_at: defaultExpiresAt,
    });

    const [isAddModalOpen, setIsAddModalOpen] = useState(false);
    const flash = usePage<any>().props.flash || {};
    const [flashJoinLink, setFlashJoinLink] = useState<string | null>(flash.join_link_url || null);

    const handleCreate = (e: React.FormEvent) => {
        e.preventDefault();
        post('/join-links', {
            onSuccess: (page) => {
                setIsAddModalOpen(false);
                reset();
                const pageFlash: any = page.props.flash || {};
                if (pageFlash.join_link_url) {
                    setFlashJoinLink(pageFlash.join_link_url);
                }
            },
        });
    };

    const handleRevoke = (id: number) => {
        if (confirm('Tem certeza que deseja revogar este link? Novas solicitações não serão permitidas.')) {
            patch(`/join-links/${id}/revoke`);
        }
    };

    const handleDelete = (id: number) => {
        if (confirm('Excluir este link o invalidará permanentemente. Solicitações já criadas não serão afetadas. Deseja continuar?')) {
            destroy(`/join-links/${id}`);
        }
    };

    const handleCopy = (text: string) => {
        navigator.clipboard.writeText(text);
        alert('Link copiado para a área de transferência!');
    };

    return (
        <AppLayout>
            <Head title="Links de Acesso" />

            <div className="py-12">
                <div className="max-w-7xl mx-auto sm:px-6 lg:px-8">

                    <div className="flex justify-between items-center mb-6">
                        <h2 className="text-2xl font-semibold text-gray-900 dark:text-gray-100">Links de acesso (Join Links)</h2>
                        <button
                            onClick={() => setIsAddModalOpen(true)}
                            className="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 active:bg-blue-900 focus:outline-none focus:border-blue-900 focus:ring ring-blue-300 disabled:opacity-25 transition ease-in-out duration-150"
                        >
                            Gerar novo link
                        </button>
                    </div>

                    <div className="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                        <div className="p-6 text-gray-900 dark:text-gray-100">
                            {links.length > 0 ? (
                                <div className="overflow-x-auto">
                                    <table className="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                                        <thead className="bg-gray-50 dark:bg-gray-900">
                                            <tr>
                                                <th scope="col" className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Função/Cargo</th>
                                                <th scope="col" className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Unidade</th>
                                                <th scope="col" className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                                <th scope="col" className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Validade</th>
                                                <th scope="col" className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Usos</th>
                                                <th scope="col" className="relative px-6 py-3"><span className="sr-only">Ações</span></th>
                                            </tr>
                                        </thead>
                                        <tbody className="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                                            {links.map((link) => (
                                                <tr key={link.id}>
                                                    <td className="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-gray-100">{link.role_name}</td>
                                                    <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">{link.unit_name || 'Global'}</td>
                                                    <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                                        <span className={`px-2 inline-flex text-xs leading-5 font-semibold rounded-full ${
                                                            link.status === 'active' && link.is_active ? 'bg-green-100 text-green-800' :
                                                            link.status === 'revoked' ? 'bg-red-100 text-red-800' : 'bg-gray-100 text-gray-800'
                                                        }`}>
                                                            {link.status === 'active' && !link.is_active ? 'expired' : link.status}
                                                        </span>
                                                    </td>
                                                    <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                                        {new Date(link.expires_at).toLocaleDateString()}
                                                    </td>
                                                    <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">{link.used_count}</td>
                                                    <td className="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                                        <div className="flex justify-end space-x-3">
                                                            {link.status === 'active' && link.is_active && (
                                                                <button
                                                                    onClick={() => handleRevoke(link.id)}
                                                                    disabled={processing}
                                                                    className="text-yellow-600 hover:text-yellow-900 dark:text-yellow-400 dark:hover:text-yellow-300 disabled:opacity-50"
                                                                >
                                                                    Revogar
                                                                </button>
                                                            )}
                                                            {(!link.is_active || link.status === 'revoked') && (
                                                                <button
                                                                    onClick={() => handleDelete(link.id)}
                                                                    disabled={processing}
                                                                    className="text-red-600 hover:text-red-900 dark:text-red-400 dark:hover:text-red-300 disabled:opacity-50"
                                                                >
                                                                    Excluir
                                                                </button>
                                                            )}
                                                        </div>
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            ) : (
                                <p className="text-gray-500 dark:text-gray-400 text-center py-4">Nenhum link de acesso encontrado.</p>
                            )}
                        </div>
                    </div>
                </div>
            </div>

            {/* Add Modal */}
            {isAddModalOpen && (
                <div className="fixed z-10 inset-0 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
                    <div className="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                        <div className="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" aria-hidden="true" onClick={() => setIsAddModalOpen(false)}></div>
                        <span className="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
                        <div className="relative z-10 inline-block align-bottom bg-white dark:bg-gray-800 rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                            <form onSubmit={handleCreate}>
                                <div className="bg-white dark:bg-gray-800 px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                                    <div className="sm:flex sm:items-start">
                                        <div className="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left w-full">
                                            <h3 className="text-lg leading-6 font-medium text-gray-900 dark:text-gray-100" id="modal-title">
                                                Gerar Link de Acesso
                                            </h3>
                                            <div className="mt-5 space-y-5">
                                                <div>
                                                    <label htmlFor="role_id" className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Função/Cargo</label>
                                                    <select
                                                        id="role_id"
                                                        value={data.role_id}
                                                        onChange={e => setData('role_id', e.target.value)}
                                                        className="block w-full pl-3 pr-10 py-2 text-base border-gray-300 dark:border-gray-600 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm rounded-md dark:bg-gray-700 dark:text-white"
                                                        required
                                                    >
                                                        <option value="">Selecione uma função/cargo</option>
                                                        {availableRoles.map(role => (
                                                            <option key={role.id} value={role.id}>{role.name}</option>
                                                        ))}
                                                    </select>
                                                    {errors.role_id && <p className="mt-2 text-sm text-red-600">{errors.role_id}</p>}
                                                </div>

                                                <div>
                                                    <label htmlFor="organization_unit_id" className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Unidade Organizacional (Opcional)</label>
                                                    <select
                                                        id="organization_unit_id"
                                                        value={data.organization_unit_id}
                                                        onChange={e => setData('organization_unit_id', e.target.value)}
                                                        className="block w-full pl-3 pr-10 py-2 text-base border-gray-300 dark:border-gray-600 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm rounded-md dark:bg-gray-700 dark:text-white"
                                                    >
                                                        <option value="">Global (Todas as unidades)</option>
                                                        {availableUnits.map(unit => (
                                                            <option key={unit.id} value={unit.id}>{unit.name}</option>
                                                        ))}
                                                    </select>
                                                    {errors.organization_unit_id && <p className="mt-2 text-sm text-red-600">{errors.organization_unit_id}</p>}
                                                </div>

                                                <div>
                                                    <label htmlFor="expires_at" className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Válido até</label>
                                                    <input
                                                        type="date"
                                                        id="expires_at"
                                                        value={data.expires_at}
                                                        onChange={e => setData('expires_at', e.target.value)}
                                                        className="focus:ring-blue-500 focus:border-blue-500 block w-full shadow-sm sm:text-sm border-gray-300 dark:border-gray-600 rounded-md dark:bg-gray-700 dark:text-white"
                                                        required
                                                    />
                                                    <p className="mt-1 text-xs text-gray-500 dark:text-gray-400">Escolha uma data futura para expirar o link.</p>
                                                    {errors.expires_at && <p className="mt-2 text-sm text-red-600 font-medium">{errors.expires_at}</p>}
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div className="bg-gray-50 dark:bg-gray-700 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                                    <button
                                        type="submit"
                                        disabled={processing}
                                        className="w-full inline-flex justify-center items-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-blue-600 text-base font-medium text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 sm:ml-3 sm:w-auto sm:text-sm disabled:opacity-75 disabled:cursor-not-allowed transition-colors"
                                    >
                                        {processing ? (
                                            <>
                                                <svg className="animate-spin -ml-1 mr-2 h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                                    <circle className="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4"></circle>
                                                    <path className="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                                </svg>
                                                Gerando...
                                            </>
                                        ) : 'Gerar link'}
                                    </button>
                                    <button
                                        type="button"
                                        disabled={processing}
                                        onClick={() => setIsAddModalOpen(false)}
                                        className="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm disabled:opacity-50 transition-colors"
                                    >
                                        Cancelar
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            )}

            {/* Created Link Modal */}
            {flashJoinLink && (
                <div className="fixed z-20 inset-0 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
                    <div className="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                        <div className="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" aria-hidden="true" onClick={() => setFlashJoinLink(null)}></div>
                        <span className="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
                        <div className="relative z-10 inline-block align-bottom bg-white dark:bg-gray-800 rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                            <div className="bg-white dark:bg-gray-800 px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                                <div className="sm:flex sm:items-start">
                                    <div className="mt-3 text-center sm:mt-0 sm:text-left w-full">
                                        <h3 className="text-lg leading-6 font-medium text-gray-900 dark:text-gray-100" id="modal-title">
                                            Link de acesso criado
                                        </h3>
                                        <div className="mt-4">
                                            <p className="text-sm text-gray-500 dark:text-gray-400 mb-2">Copie o link abaixo para compartilhar.</p>
                                            <div className="flex">
                                                <input
                                                    type="text"
                                                    readOnly
                                                    value={flashJoinLink}
                                                    className="flex-1 focus:ring-blue-500 focus:border-blue-500 block w-full rounded-none rounded-l-md sm:text-sm border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                                                />
                                                <button
                                                    onClick={() => handleCopy(flashJoinLink)}
                                                    className="-ml-px relative inline-flex items-center space-x-2 px-4 py-2 border border-gray-300 dark:border-gray-600 text-sm font-medium rounded-r-md text-gray-700 bg-gray-50 hover:bg-gray-100 dark:bg-gray-700 dark:text-white dark:hover:bg-gray-600 focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500"
                                                >
                                                    Copiar
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div className="bg-gray-50 dark:bg-gray-700 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                                <button
                                    type="button"
                                    onClick={() => setFlashJoinLink(null)}
                                    className="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-blue-600 text-base font-medium text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 sm:ml-3 sm:w-auto sm:text-sm"
                                >
                                    Fechar
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            )}
        </AppLayout>
    );
}
