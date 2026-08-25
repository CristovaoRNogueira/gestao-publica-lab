import React from 'react';
import { Head, Link } from '@inertiajs/react';

export default function PendingApproval() {
    return (
        <>
            <Head title="Solicitação Enviada" />
            <div className="min-h-screen flex items-center justify-center bg-gray-50 dark:bg-gray-900">
                <div className="w-full max-w-md p-8 bg-white dark:bg-gray-800 rounded-lg shadow-md text-center">
                    <h1 className="text-2xl font-bold text-gray-900 dark:text-white mb-6">
                        SGPC
                    </h1>

                    <div className="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-yellow-100 dark:bg-yellow-900/30 mb-4">
                        <svg className="h-6 w-6 text-yellow-600 dark:text-yellow-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>

                    <h2 className="text-xl font-semibold text-gray-900 dark:text-white mb-4">
                        Solicitação enviada
                    </h2>

                    <p className="text-gray-600 dark:text-gray-400 mb-2">
                        Seu cadastro foi recebido e está aguardando aprovação de um administrador.
                    </p>

                    <p className="text-gray-600 dark:text-gray-400 mb-8">
                        Você será liberado assim que o acesso for aprovado.
                    </p>

                    <div className="border-t border-gray-200 dark:border-gray-700 pt-6">
                        <Link
                            href="/logout"
                            method="post"
                            as="button"
                            className="inline-flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-gray-700 bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-200 dark:hover:bg-gray-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-500"
                        >
                            Sair
                        </Link>
                    </div>
                </div>
            </div>
        </>
    );
}
