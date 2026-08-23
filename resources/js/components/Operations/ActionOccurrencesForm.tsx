import React, { useState } from 'react';

import { getAppTimezone } from '@/utils/date';

export interface OccurrenceData {
    id?: number;
    start_at: string;
    end_at: string;
    all_day: boolean;
}

interface Props {
    occurrences: OccurrenceData[];
    updateOccurrence: (index: number, updates: any) => void;
    removeOccurrence: (index: number) => void;
    addOccurrence: (dateStr: string) => void;
    errors: Record<string, string>;
}

const splitDateTime = (dateTimeStr: string | null) => {
    if (!dateTimeStr) return { date: '', time: '' };
    const normalizedStr = dateTimeStr.replace(' ', 'T');
    if (normalizedStr.includes('T')) {
        const [d, t] = normalizedStr.split('T');
        return { date: d.substring(0, 10), time: t.substring(0, 5) };
    }
    return { date: normalizedStr.substring(0, 10), time: '' };
};

const joinDateTime = (date: string, time: string) => {
    if (!date) return '';
    if (!time) return date;
    return `${date}T${time}`;
};

export const ActionOccurrencesForm: React.FC<Props> = ({ occurrences, updateOccurrence, removeOccurrence, addOccurrence, errors }) => {
    
    const [pendingDays, setPendingDays] = useState<string[]>([]);

    const groupedIndices = occurrences.reduce((groups, occ, index) => {
        let datePart = '';
        if (occ.start_at) {
            const { date } = splitDateTime(occ.start_at);
            if (date) datePart = date;
        }
        if (!groups[datePart]) groups[datePart] = [];
        groups[datePart].push(index);
        return groups;
    }, {} as Record<string, number[]>);

    const validDates = Array.from(new Set([
        ...Object.keys(groupedIndices).filter(k => k !== ''),
        ...pendingDays.filter(d => d !== '')
    ])).sort();

    const emptyPendingCount = pendingDays.filter(d => d === '').length;
    const occurrencesWithoutDate = groupedIndices[''] || [];

    const handleAddDay = () => {
        setPendingDays([...pendingDays, '']);
    };

    const getDisplayDate = (dateKey: string) => {
        if (!dateKey) return 'Novo dia';
        const d = new Date(dateKey + 'T12:00:00Z');
        return d.toLocaleDateString('pt-BR', { timeZone: getAppTimezone(), weekday: 'long', day: '2-digit', month: 'long', year: 'numeric' });
    };

    return (
        <div className="bg-white dark:bg-gray-800 p-6 rounded-lg shadow-sm border border-gray-100 dark:border-gray-700">
            <div className="flex justify-between items-center mb-6">
                <div>
                    <h2 className="text-lg font-medium text-gray-900 dark:text-gray-100">Agenda da Atividade</h2>
                    <p className="text-sm text-gray-500 dark:text-gray-400 mt-1">
                        Defina os dias e os intervalos de horário em que esta atividade ocorrerá.
                    </p>
                </div>
                <button
                    type="button"
                    onClick={handleAddDay}
                    className="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 focus:bg-blue-700 active:bg-blue-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150 shadow-sm"
                >
                    + Adicionar dia
                </button>
            </div>

            {occurrences.length === 0 && pendingDays.length === 0 ? (
                <div className="text-center py-12 bg-gray-50 dark:bg-gray-900/50 rounded-lg border border-dashed border-gray-300 dark:border-gray-700">
                    <p className="text-gray-500 dark:text-gray-400 text-sm">Nenhum dia cadastrado para esta ação.</p>
                    <button type="button" onClick={handleAddDay} className="mt-3 text-blue-600 dark:text-blue-400 font-medium hover:underline text-sm">
                        Adicionar o primeiro dia
                    </button>
                </div>
            ) : (
                <div className="space-y-8">
                    {/* Render empty pending days */}
                    {Array.from({ length: emptyPendingCount }).map((_, idx) => (
                        <div key={`pending-empty-${idx}`} className="mb-6 bg-gray-50 dark:bg-gray-900/30 p-4 rounded-lg border border-gray-200 dark:border-gray-700">
                            <h3 className="text-sm font-semibold text-gray-700 dark:text-gray-300 capitalize mb-3 border-b border-gray-200 dark:border-gray-700 pb-2">
                                Novo dia
                            </h3>
                            <div className="flex items-center gap-4">
                                <div className="flex-1 max-w-sm">
                                    <label className="block text-gray-500 dark:text-gray-400 text-[10px] font-bold mb-1 uppercase tracking-wider">Data do novo grupo</label>
                                    <input
                                        type="date"
                                        onChange={e => {
                                            const newDate = e.target.value;
                                            if (newDate) {
                                                const newPending = [...pendingDays];
                                                const emptyIndex = newPending.indexOf('');
                                                if (emptyIndex !== -1) {
                                                    newPending[emptyIndex] = newDate;
                                                    setPendingDays(newPending);
                                                }
                                            }
                                        }}
                                        className="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm py-1.5 px-2"
                                    />
                                </div>
                                <button
                                    type="button"
                                    onClick={() => {
                                        const newPending = [...pendingDays];
                                        const emptyIndex = newPending.indexOf('');
                                        if (emptyIndex !== -1) newPending.splice(emptyIndex, 1);
                                        setPendingDays(newPending);
                                    }}
                                    className="text-red-500 hover:text-red-700 text-sm font-medium mt-5"
                                >
                                    Cancelar
                                </button>
                            </div>
                        </div>
                    ))}

                    {/* Render valid date groups */}
                    {validDates.map(dateKey => {
                        const indices = groupedIndices[dateKey] || [];
                        return (
                            <div key={dateKey} className="mb-6">
                                <h3 className="text-sm font-semibold text-gray-700 dark:text-gray-300 capitalize mb-3 border-b border-gray-200 dark:border-gray-700 pb-2">
                                    {getDisplayDate(dateKey)}
                                </h3>
                                
                                {indices.length === 0 ? (
                                    <div className="py-4 text-center border border-dashed border-gray-200 dark:border-gray-700 rounded-lg bg-gray-50 dark:bg-gray-900/30 mb-3">
                                        <p className="text-xs text-gray-500 dark:text-gray-400">Nenhum intervalo adicionado neste dia.</p>
                                    </div>
                                ) : (
                                    <div className="space-y-3">
                                        {indices.map(index => {
                                            const occ = occurrences[index];
                                            const start = splitDateTime(occ.start_at);
                                            const end = splitDateTime(occ.end_at);
                                            const isMultiDay = end.date !== '' && start.date !== '' && start.date !== end.date;
                                            
                                            return (
                                                <div key={index} className="bg-gray-50 dark:bg-gray-900/50 p-4 rounded-lg border border-gray-200 dark:border-gray-700 relative">
                                                    <button
                                                        type="button"
                                                        onClick={() => removeOccurrence(index)}
                                                        className="absolute top-4 right-4 text-gray-400 hover:text-red-500 text-xs font-medium"
                                                    >
                                                        Remover
                                                    </button>
                                                    
                                                    <div className="flex items-center mb-3">
                                                        <label className="flex items-center text-sm text-gray-700 dark:text-gray-300">
                                                            <input
                                                                type="checkbox"
                                                                checked={occ.all_day}
                                                                onChange={e => updateOccurrence(index, { all_day: e.target.checked })}
                                                                className="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50 dark:bg-gray-700 dark:border-gray-600"
                                                            />
                                                            <span className="ml-2 font-medium">Dia inteiro</span>
                                                        </label>
                                                    </div>
                                                    
                                                    <div className={`grid grid-cols-1 ${occ.all_day ? 'sm:grid-cols-1' : 'sm:grid-cols-2'} gap-4 mt-2`}>
                                                        
                                                        {!occ.all_day && (
                                                            <>
                                                                <div>
                                                                    <label className="block text-gray-500 dark:text-gray-400 text-[10px] font-bold mb-1 uppercase tracking-wider">Início</label>
                                                                    <input
                                                                        type="time"
                                                                        required
                                                                        value={start.time}
                                                                        onChange={e => updateOccurrence(index, { start_at: joinDateTime(start.date, e.target.value) })}
                                                                        className="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm py-1.5 px-2"
                                                                    />
                                                                </div>
                                                                <div>
                                                                    <label className="block text-gray-500 dark:text-gray-400 text-[10px] font-bold mb-1 uppercase tracking-wider">Fim (opcional)</label>
                                                                    <input
                                                                        type="time"
                                                                        value={end.time}
                                                                        onChange={e => {
                                                                            const targetDate = isMultiDay ? end.date : start.date;
                                                                            updateOccurrence(index, { end_at: e.target.value ? joinDateTime(targetDate, e.target.value) : null });
                                                                        }}
                                                                        className="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm py-1.5 px-2"
                                                                    />
                                                                </div>
                                                            </>
                                                        )}

                                                        {isMultiDay && (
                                                            <div className="sm:col-span-3">
                                                                <label className="block text-gray-500 dark:text-gray-400 text-[10px] font-bold mb-1 uppercase tracking-wider">Data Final</label>
                                                                <input
                                                                    type="date"
                                                                    value={end.date}
                                                                    onChange={e => updateOccurrence(index, { end_at: joinDateTime(e.target.value, end.time) })}
                                                                    className="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm py-1.5 px-2"
                                                                />
                                                            </div>
                                                        )}
                                                    </div>
                                                    
                                                    

                                                    
                                                    {(errors[`occurrences.${index}.start_at`] || errors[`occurrences.${index}.end_at`]) && (
                                                        <p className="text-red-500 text-xs mt-1">Verifique as datas inseridas.</p>
                                                    )}
                                                </div>
                                            );
                                        })}
                                    </div>
                                )}
                                
                                <div className="mt-4 border-t border-gray-100 dark:border-gray-800 pt-3">
                                    <button 
                                        type="button" 
                                        onClick={() => addOccurrence(dateKey)} 
                                        className="px-3 py-1.5 bg-blue-50 text-blue-600 dark:bg-blue-900/30 dark:text-blue-400 rounded-md hover:bg-blue-100 dark:hover:bg-blue-900/50 transition-colors text-xs font-medium"
                                    >
                                        + Adicionar intervalo
                                    </button>
                                </div>
                            </div>
                        );
                    })}

                    {/* Fallback for occurrences without a date (should not happen normally) */}
                    {occurrencesWithoutDate.length > 0 && (
                        <div className="mb-6">
                            <h3 className="text-sm font-semibold text-red-600 mb-3 border-b border-red-200 pb-2">
                                Ocorrências sem data (Requer atenção)
                            </h3>
                            <div className="space-y-3">
                                {/* Similar mapping for occurrencesWithoutDate here if really needed, but we can just map it like above */}
                                {occurrencesWithoutDate.map(index => {
                                    const occ = occurrences[index];
                                    return (
                                        <div key={index} className="bg-red-50 p-4 rounded-lg border border-red-200 relative">
                                             <button type="button" onClick={() => removeOccurrence(index)} className="absolute top-4 right-4 text-gray-400 hover:text-red-500 text-xs font-medium">Remover</button>
                                             <div className="mt-2">
                                                 <label className="block text-red-500 text-[10px] font-bold mb-1 uppercase">Definir data</label>
                                                 <input type="date" onChange={e => updateOccurrence(index, { start_at: e.target.value })} className="w-full rounded-md border-gray-300 text-sm py-1.5 px-2" />
                                             </div>
                                        </div>
                                    );
                                })}
                            </div>
                        </div>
                    )}
                </div>
            )}
        </div>
    );
};
