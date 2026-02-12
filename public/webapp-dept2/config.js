// Конфігурація форми — Відділ 2
const FORM_CONFIG = {
    title: '📊 Звіт менеджера',
    subtitle: 'Заповніть форму звіту за день',
    apiBase: window.location.origin + '/api/dept2',

    // Секції з полями метрик
    sections: [
        {
            title: '📈 Показники',
            fields: [
                { id: 'calls_count', label: '📞 Кількість дзвінків', type: 'number', default: 0 },
                { id: 'shows_count', label: '🏠 Кількість показів', type: 'number', default: 0 },
                { id: 'conversion_percent', label: '📊 % конверсії (0-100)', type: 'percent', default: 0 },
                { id: 'comment', label: '💬 Коментар', type: 'text', default: '' },
            ]
        }
    ]
};
