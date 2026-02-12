// Конфігурація форми — Відділ 1
const FORM_CONFIG = {
    title: '📊 Звіт менеджера',
    subtitle: 'Заповніть форму звіту за день',
    apiBase: window.location.origin + '/api',

    // Секції з полями метрик
    sections: [
        {
            title: '📈 Показники діяльності',
            fields: [
                { id: 'leads_transferred', label: '👤 Передано лідів', type: 'number', default: 0 },
                { id: 'shows_organized', label: '🏠 Організовано показів', type: 'number', default: 0 },
                { id: 'owner_meetings', label: '🤝 Зустрічей з власником', type: 'number', default: 0 },
                { id: 'crm_added', label: '📋 Додано в CRM', type: 'number', default: 0 },
                { id: 'site_added', label: '🌐 Додано на сайт', type: 'number', default: 0 },
                { id: 'edits', label: '✏️ Правки', type: 'number', default: 0, hint: 'Додано в тг-канал, правки' },
            ]
        },
        {
            title: '📞 Дзвінки',
            fields: [
                { id: 'successful_calls', label: '📞 Кількість дзвінків протягом робочого дня', type: 'number', default: 0 },
                { id: 'calls_on_forward', label: '📲 Кількість дзвінків на переадресації з 18:00 до 21:00', type: 'number', default: 0 },
                { id: 'calls_accepted_line', label: '📊 % на лінії (0-100)', type: 'percent', default: 0 },
                { id: 'calls_accepted_forward', label: '📲 % переадресації (0-100)', type: 'percent', default: 0 },
            ]
        }
    ]
};
