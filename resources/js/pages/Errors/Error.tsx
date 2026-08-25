import { Head, Link } from '@inertiajs/react';

interface Props {
    status: number;
    message?: string;
}

export default function Error({ status, message }: Props) {
    const title = {
        404: 'Página não encontrada',
        405: 'Método não permitido',
        419: 'Sessão Expirada',
        429: 'Muitas Requisições',
        500: 'Erro Interno',
        503: 'Serviço Indisponível',
    }[status] || 'Erro';

    const defaultMessage = {
        404: 'Não foi possível encontrar a página solicitada.',
        405: 'A operação solicitada não está disponível para este endereço.',
        419: 'Sua sessão expirou por inatividade. Por favor, retorne ao login e tente novamente.',
        429: 'Você realizou muitas tentativas. Aguarde alguns instantes e tente novamente.',
        500: 'Não foi possível concluir esta operação. Ocorreu um erro interno.',
        503: 'O serviço está temporariamente indisponível. Tente novamente mais tarde.',
    }[status] || 'Um erro inesperado ocorreu.';

    const description = message || defaultMessage;

    return (
        <div className="min-h-screen bg-gray-50 flex flex-col justify-center py-12 sm:px-6 lg:px-8">
            <Head title={title} />
            <div className="sm:mx-auto sm:w-full sm:max-w-md">
                <div className="bg-white dark:bg-gray-800 py-8 px-4 shadow sm:rounded-lg sm:px-10 text-center">
                    <div className="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-indigo-100 dark:bg-indigo-900 mb-4">
                        {status === 404 ? (
                            <svg className="h-6 w-6 text-indigo-600 dark:text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        ) : (
                            <svg className="h-6 w-6 text-indigo-600 dark:text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                        )}
                    </div>
                    <h2 className="mt-6 text-center text-3xl font-extrabold text-gray-900 dark:text-white">
                        {status}
                    </h2>
                    <p className="mt-2 text-center text-sm font-medium text-gray-900 dark:text-white">
                        {title}
                    </p>
                    <div className="mt-4 text-sm text-gray-500 dark:text-gray-400">
                        {description}
                    </div>

                    <div className="mt-6">
                        <Link
                            href={status === 419 ? '/login' : '/'}
                            className="w-full flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500"
                        >
                            {status === 419 ? 'Ir para Login' : 'Voltar ao Início'}
                        </Link>
                    </div>
                </div>
            </div>
        </div>
    );
}
