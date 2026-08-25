import React, { useState, useEffect } from 'react';
import { Head, Link, usePage, useForm } from '@inertiajs/react';
import { AppLayout } from '../../layouts/AppLayout';
import { EmptyState } from '../../components/ui/EmptyState';

interface User {
    id: number;
    name: string;
    email: string;
}

interface Role {
    id: number;
    name: string;
    slug: string;
}

interface Membership {
    id: number;
    user: User;
    roles: Role[];
    status: string;
}

interface OrganizationUnit {
    id: number;
    name: string;
    parent_id: number | null;
}

interface PageProps {
    memberships: Membership[];
    availableRoles: Role[];
    availableUnits: OrganizationUnit[];
}

export default function Index({ memberships, availableRoles, availableUnits }: PageProps) {
    const { auth } = usePage<any>().props;
    const { patch, post, delete: destroy, processing } = useForm();
    const [activeTab, setActiveTab] = useState('active');

    const [isAddModalOpen, setIsAddModalOpen] = useState(false);
    const [setupLink, setSetupLink] = useState<string | null>(null);
    const { flash } = usePage<any>().props;

    useEffect(() => {
        if (flash?.password_setup_link) {
            setSetupLink(flash.password_setup_link);
        }
    }, [flash]);

    const addForm = useForm({
        name: '',
        email: '',
        role_id: '',
        organization_unit_id: '',
        access_mode: 'link',
        password: '',
        password_confirmation: '',
    });

    const handleAddSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        addForm.post('/memberships/manual', {
            onSuccess: () => {
                setIsAddModalOpen(false);
                addForm.reset();
            },
        });
    };

    const copyToClipboard = async (text: string) => {
        try {
            await navigator.clipboard.writeText(text);
            alert('Link copiado para a área de transferência!');
        } catch (err) {
            console.error('Falha ao copiar:', err);
        }
    };

    const handleActivate = (id: number) => {
        if (confirm('Tem certeza que deseja ativar este membro?')) {
            patch(`/memberships/${id}/activate`);
        }
    };

    const handleDeactivate = (id: number) => {
        if (confirm('Desativar este membro removerá seu acesso à organização.')) {
            patch(`/memberships/${id}/deactivate`);
        }
    };

    const handleApprove = (id: number) => {
        if (confirm('Tem certeza que deseja aprovar o acesso deste usuário?')) {
            patch(`/memberships/${id}/approve`);
        }
    };

    const handleReject = (id: number) => {
        if (confirm('Rejeitar esta solicitação impedirá o acesso do usuário à organização.')) {
            patch(`/memberships/${id}/reject`);
        }
    };

    const handleDelete = (id: number) => {
        if (confirm('Tem certeza que deseja excluir este membro? Esta ação não pode ser desfeita.')) {
            destroy(`/memberships/${id}`);
        }
    };

    const handleResetPassword = (id: number) => {
        if (confirm('Gerar link de redefinição de senha para este membro?')) {
            post(`/memberships/${id}/reset-password-link`);
        }
    };

    const filteredMemberships = memberships.filter(m => m.status === activeTab);

    return (
        <>
            <Head title="Membros" />

            <div className="max-w-7xl mx-auto">
                <div className="mb-6 flex items-center justify-between">
                    <h1 className="text-2xl font-bold text-gray-900 dark:text-white">
                        Membros da Prefeitura
                    </h1>
                    <div className="flex space-x-3">
                        {auth.capabilities.includes('memberships.manage') && (
                            <button
                                onClick={() => setIsAddModalOpen(true)}
                                className="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-green-600 hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500"
                            >
                                Adicionar membro
                            </button>
                        )}
                        {auth.capabilities.includes('invitations.manage') && (
                            <Link
                                href="/invitations/create"
                                className="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500"
                            >
                                Convidar pessoa
                            </Link>
                        )}
                    </div>
                </div>

                <div className="mb-4 border-b border-gray-200 dark:border-gray-700">
                    <nav className="-mb-px flex space-x-8 flex-nowrap overflow-x-auto" aria-label="Tabs">
                        {[
                            { id: 'active', name: 'Ativos' },
                            { id: 'pending', name: 'Aguardando aprovação' },
                            { id: 'inactive', name: 'Inativos' },
                            { id: 'rejected', name: 'Recusados' },
                        ].map((tab) => {
                            const count = memberships.filter(m => m.status === tab.id).length;
                            return (
                                <button
                                    key={tab.id}
                                    onClick={() => setActiveTab(tab.id)}
                                    className={`
                                        whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm
                                        ${activeTab === tab.id
                                            ? 'border-indigo-500 text-indigo-600 dark:text-indigo-400'
                                            : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 dark:text-gray-400 dark:hover:text-gray-300'
                                        }
                                    `}
                                >
                                    {tab.name}
                                    {tab.id === 'pending' ? (
                                        count > 0 && (
                                            <span className="ml-2 bg-yellow-100 text-yellow-800 dark:bg-yellow-800 dark:text-yellow-100 py-0.5 px-2 rounded-full text-xs">
                                                {count}
                                            </span>
                                        )
                                    ) : (
                                        <span className="ml-2 bg-gray-100 text-gray-900 dark:bg-gray-700 dark:text-gray-100 py-0.5 px-2 rounded-full text-xs">
                                            {count}
                                        </span>
                                    )}
                                </button>
                            );
                        })}
                    </nav>
                </div>

                <div className="bg-white dark:bg-gray-800 shadow rounded-lg overflow-hidden">
                    <div className="overflow-x-auto">
                        <table className="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead className="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th scope="col" className="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                        Usuário
                                    </th>
                                    <th scope="col" className="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                        E-mail
                                    </th>
                                    <th scope="col" className="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                        Status
                                    </th>
                                    <th scope="col" className="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                        Funções
                                    </th>
                                    <th scope="col" className="relative px-6 py-3">
                                        <span className="sr-only">Ações</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                                {filteredMemberships.map((membership) => (
                                    <tr key={membership.id}>
                                        <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                                            {membership.user.name}
                                        </td>
                                        <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                            {membership.user.email}
                                        </td>
                                        <td className="px-6 py-4 whitespace-nowrap text-sm">
                                            <span className={`px-2 inline-flex text-xs leading-5 font-semibold rounded-full ${
                                                membership.status === 'active' ? 'bg-green-100 text-green-800 dark:bg-green-800 dark:text-green-100' :
                                                membership.status === 'inactive' ? 'bg-red-100 text-red-800 dark:bg-red-800 dark:text-red-100' :
                                                membership.status === 'pending' ? 'bg-yellow-100 text-yellow-800 dark:bg-yellow-800 dark:text-yellow-100' :
                                                'bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-100'
                                            }`}>
                                                {membership.status === 'active' ? 'Ativo' :
                                                 membership.status === 'inactive' ? 'Inativo' :
                                                 membership.status === 'pending' ? 'Aguardando aprovação' :
                                                 membership.status === 'rejected' ? 'Acesso recusado' : membership.status}
                                            </span>
                                        </td>
                                        <td className="px-6 py-4 text-sm text-gray-500 dark:text-gray-400">
                                            <div className="flex flex-wrap gap-1">
                                                {membership.roles.length > 0 ? (
                                                    membership.roles.map(role => (
                                                        <span key={role.id} className="px-2 inline-flex text-xs leading-5 font-medium rounded-md bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200">
                                                            {role.name}
                                                        </span>
                                                    ))
                                                ) : (
                                                    <span className="text-gray-400 italic">Nenhuma função</span>
                                                )}
                                            </div>
                                        </td>
                                        <td className="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                            <div className="flex justify-end space-x-3">
                                                {membership.user.id !== auth.user.id ? (
                                                    <>
                                                        {['active', 'inactive'].includes(membership.status) && auth.capabilities?.includes('memberships.roles.manage') && (
                                                            <Link href={`/memberships/${membership.id}/edit`} className="text-blue-600 hover:text-blue-900 dark:text-blue-400 dark:hover:text-blue-300">
                                                                Editar
                                                            </Link>
                                                        )}
                                                        {auth.capabilities?.includes('memberships.manage') && (
                                                            <>
                                                                {['active', 'inactive'].includes(membership.status) && (
                                                                    <button
                                                                        onClick={() => handleResetPassword(membership.id)}
                                                                        disabled={processing}
                                                                        className="text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-gray-200 disabled:opacity-50"
                                                                    >
                                                                        Redefinir senha
                                                                    </button>
                                                                )}
                                                                {membership.status === 'active' && (
                                                                    <button
                                                                        onClick={() => handleDeactivate(membership.id)}
                                                                        disabled={processing}
                                                                        className="text-yellow-600 hover:text-yellow-900 dark:text-yellow-400 dark:hover:text-yellow-300 disabled:opacity-50"
                                                                    >
                                                                        Desativar
                                                                    </button>
                                                                )}
                                                                {membership.status === 'inactive' && (
                                                                    <button
                                                                        onClick={() => handleActivate(membership.id)}
                                                                        disabled={processing}
                                                                        className="text-green-600 hover:text-green-900 dark:text-green-400 dark:hover:text-green-300 disabled:opacity-50"
                                                                    >
                                                                        Reativar
                                                                    </button>
                                                                )}
                                                                {membership.status === 'pending' && (
                                                                    <>
                                                                        <button
                                                                            onClick={() => handleApprove(membership.id)}
                                                                            disabled={processing}
                                                                            className="text-green-600 hover:text-green-900 dark:text-green-400 dark:hover:text-green-300 disabled:opacity-50"
                                                                        >
                                                                            Aprovar
                                                                        </button>
                                                                        <button
                                                                            onClick={() => handleReject(membership.id)}
                                                                            disabled={processing}
                                                                            className="text-yellow-600 hover:text-yellow-900 dark:text-yellow-400 dark:hover:text-yellow-300 disabled:opacity-50"
                                                                        >
                                                                            Rejeitar
                                                                        </button>
                                                                    </>
                                                                )}
                                                                {['inactive', 'pending', 'rejected'].includes(membership.status) && (
                                                                    <button
                                                                        onClick={() => handleDelete(membership.id)}
                                                                        disabled={processing}
                                                                        className="text-red-600 hover:text-red-900 dark:text-red-400 dark:hover:text-red-300 disabled:opacity-50"
                                                                    >
                                                                        Excluir
                                                                    </button>
                                                                )}
                                                            </>
                                                        )}
                                                    </>
                                                ) : (
                                                    <span className="text-gray-500 italic">Você</span>
                                                )}
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                        {filteredMemberships.length === 0 && (
                            <div className="p-6">
                                <EmptyState
                                    title="Nenhum membro encontrado"
                                    description="Não há membros nesta categoria no momento."
                                    icon={
                                        <svg className="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                        </svg>
                                    }
                                />
                            </div>
                        )}
                    </div>
                </div>
            </div>

            {isAddModalOpen && (
                <div className="fixed z-50 inset-0 overflow-y-auto">
                    <div className="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                        <div className="fixed inset-0 bg-gray-500/75 transition-opacity" aria-hidden="true" onClick={() => setIsAddModalOpen(false)}></div>

                        <span className="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                        <div className="relative z-10 inline-block align-bottom bg-white dark:bg-gray-800 rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                            <form onSubmit={handleAddSubmit}>
                                <div className="bg-white dark:bg-gray-800 px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                                    <h3 className="text-lg leading-6 font-medium text-gray-900 dark:text-white mb-4">
                                        Adicionar membro manualmente
                                    </h3>
                                    <div className="space-y-4">
                                        <div>
                                            <label className="block text-sm font-medium text-gray-700 dark:text-gray-300">Nome</label>
                                            <input
                                                type="text"
                                                required
                                                value={addForm.data.name}
                                                onChange={e => addForm.setData('name', e.target.value)}
                                                className="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                                            />
                                            {addForm.errors.name && <div className="text-red-500 text-xs mt-1">{addForm.errors.name}</div>}
                                        </div>
                                        <div>
                                            <label className="block text-sm font-medium text-gray-700 dark:text-gray-300">E-mail</label>
                                            <input
                                                type="email"
                                                required
                                                value={addForm.data.email}
                                                onChange={e => addForm.setData('email', e.target.value)}
                                                className="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                                            />
                                            {addForm.errors.email && <div className="text-red-500 text-xs mt-1">{addForm.errors.email}</div>}
                                        </div>
                                        <div>
                                            <label className="block text-sm font-medium text-gray-700 dark:text-gray-300">Função</label>
                                            <select
                                                required
                                                value={addForm.data.role_id}
                                                onChange={e => addForm.setData('role_id', e.target.value)}
                                                className="mt-1 block w-full bg-white border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                                            >
                                                <option value="">Selecione...</option>
                                                {availableRoles.map(r => (
                                                    <option key={r.id} value={r.id}>{r.name}</option>
                                                ))}
                                            </select>
                                            {addForm.errors.role_id && <div className="text-red-500 text-xs mt-1">{addForm.errors.role_id}</div>}
                                        </div>
                                        <div>
                                            <label className="block text-sm font-medium text-gray-700 dark:text-gray-300">Unidade Organizacional (Opcional)</label>
                                            <select
                                                value={addForm.data.organization_unit_id}
                                                onChange={e => addForm.setData('organization_unit_id', e.target.value)}
                                                className="mt-1 block w-full bg-white border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                                            >
                                                <option value="">Acesso Global (Sem Unidade)</option>
                                                {availableUnits.map(u => (
                                                    <option key={u.id} value={u.id}>{u.name}</option>
                                                ))}
                                            </select>
                                            {addForm.errors.organization_unit_id && <div className="text-red-500 text-xs mt-1">{addForm.errors.organization_unit_id}</div>}
                                        </div>
                                        <div>
                                            <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Forma de acesso</label>
                                            <div className="space-y-2">
                                                <div className="flex items-center">
                                                    <input
                                                        id="access_mode_link"
                                                        name="access_mode"
                                                        type="radio"
                                                        value="link"
                                                        checked={addForm.data.access_mode === 'link'}
                                                        onChange={e => addForm.setData('access_mode', e.target.value)}
                                                        className="focus:ring-indigo-500 h-4 w-4 text-indigo-600 border-gray-300"
                                                    />
                                                    <label htmlFor="access_mode_link" className="ml-3 block text-sm font-medium text-gray-700 dark:text-gray-300">
                                                        Gerar link para definir senha
                                                    </label>
                                                </div>
                                                <div className="flex items-center">
                                                    <input
                                                        id="access_mode_password"
                                                        name="access_mode"
                                                        type="radio"
                                                        value="password"
                                                        checked={addForm.data.access_mode === 'password'}
                                                        onChange={e => addForm.setData('access_mode', e.target.value)}
                                                        className="focus:ring-indigo-500 h-4 w-4 text-indigo-600 border-gray-300"
                                                    />
                                                    <label htmlFor="access_mode_password" className="ml-3 block text-sm font-medium text-gray-700 dark:text-gray-300">
                                                        Criar senha agora
                                                    </label>
                                                </div>
                                            </div>
                                            {addForm.errors.access_mode && <div className="text-red-500 text-xs mt-1">{addForm.errors.access_mode}</div>}
                                        </div>

                                        {addForm.data.access_mode === 'password' && (
                                            <>
                                                <div>
                                                    <label className="block text-sm font-medium text-gray-700 dark:text-gray-300">Senha</label>
                                                    <input
                                                        type="password"
                                                        required
                                                        value={addForm.data.password}
                                                        onChange={e => addForm.setData('password', e.target.value)}
                                                        className="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                                                    />
                                                    {addForm.errors.password && <div className="text-red-500 text-xs mt-1">{addForm.errors.password}</div>}
                                                </div>
                                                <div>
                                                    <label className="block text-sm font-medium text-gray-700 dark:text-gray-300">Confirmar Senha</label>
                                                    <input
                                                        type="password"
                                                        required
                                                        value={addForm.data.password_confirmation}
                                                        onChange={e => addForm.setData('password_confirmation', e.target.value)}
                                                        className="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                                                    />
                                                </div>
                                            </>
                                        )}
                                    </div>
                                </div>
                                <div className="bg-gray-50 dark:bg-gray-700 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                                    <button
                                        type="submit"
                                        disabled={addForm.processing}
                                        className="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-indigo-600 text-base font-medium text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:ml-3 sm:w-auto sm:text-sm disabled:opacity-50"
                                    >
                                        Adicionar
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => setIsAddModalOpen(false)}
                                        className="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm dark:bg-gray-800 dark:text-gray-300 dark:border-gray-600 dark:hover:bg-gray-700"
                                    >
                                        Cancelar
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            )}

            {setupLink && (
                <div className="fixed z-50 inset-0 overflow-y-auto">
                    <div className="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                        <div className="fixed inset-0 bg-gray-500/75 transition-opacity" aria-hidden="true" onClick={() => setSetupLink(null)}></div>

                        <span className="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                        <div className="relative z-10 inline-block align-bottom bg-white dark:bg-gray-800 rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                            <div className="bg-white dark:bg-gray-800 px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                                <div className="sm:flex sm:items-start">
                                    <div className="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-green-100 dark:bg-green-900 sm:mx-0 sm:h-10 sm:w-10">
                                        <svg className="h-6 w-6 text-green-600 dark:text-green-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M5 13l4 4L19 7" />
                                        </svg>
                                    </div>
                                    <div className="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left w-full">
                                        <h3 className="text-lg leading-6 font-medium text-gray-900 dark:text-white">
                                            Link de definição de senha gerado
                                        </h3>
                                        <div className="mt-2">
                                            <p className="text-sm text-gray-500 dark:text-gray-400 mb-4">
                                                O membro foi criado com sucesso. Compartilhe o link abaixo com a pessoa para que ela possa definir sua senha de acesso. Por segurança, este link não será exibido novamente.
                                            </p>
                                            <div className="flex mt-1 rounded-md shadow-sm">
                                                <div className="relative flex-grow focus-within:z-10">
                                                    <input
                                                        type="text"
                                                        readOnly
                                                        value={setupLink}
                                                        className="focus:ring-indigo-500 focus:border-indigo-500 block w-full rounded-none rounded-l-md sm:text-sm border-gray-300 dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                                                    />
                                                </div>
                                                <button
                                                    type="button"
                                                    onClick={() => copyToClipboard(setupLink)}
                                                    className="-ml-px relative inline-flex items-center space-x-2 px-4 py-2 border border-gray-300 dark:border-gray-600 text-sm font-medium rounded-r-md text-gray-700 dark:text-gray-200 bg-gray-50 dark:bg-gray-700 hover:bg-gray-100 dark:hover:bg-gray-600 focus:outline-none focus:ring-1 focus:ring-indigo-500 focus:border-indigo-500"
                                                >
                                                    <svg className="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m0 0h2a2 2 0 012 2v3m2 4H10m0 0l3-3m-3 3l3 3" />
                                                    </svg>
                                                    <span>Copiar</span>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div className="bg-gray-50 dark:bg-gray-700 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                                <button
                                    type="button"
                                    onClick={() => setSetupLink(null)}
                                    className="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-indigo-600 text-base font-medium text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:ml-3 sm:w-auto sm:text-sm"
                                >
                                    Concluir
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            )}
        </>
    );
}

Index.layout = (page: React.ReactNode) => <AppLayout>{page}</AppLayout>;
