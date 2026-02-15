// Конфігурація форми — Відділ 2
const FORM_CONFIG = {
    title: '📊 Звіт менеджера',
    subtitle: 'Заповніть форму звіту за день',
    apiBase: window.location.origin + '/api/dept2',

    // Маппінг категорія → тип форми
    categoryFormType: {
        'оренда': 'rental_sale',
        'продаж': 'rental_sale',
        'комерція': 'commercial_invest',
        'інвестиції': 'commercial_invest',
    },

    // Форми для різних типів категорій
    formTypes: {
        rental_sale: {
            sections: [
                {
                    title: '📥 Ліди та зустрічі',
                    fields: [
                        { id: 'leads_total', label: 'Отримано лідів всього', type: 'number', default: 0 },
                        { id: 'client_meetings', label: 'Зустрічей з клієнтом (в офісі/онлайн)', type: 'number', default: 0 },
                        { id: 'shows', label: 'Покази', type: 'number', default: 0 },
                        { id: 'banners_placed', label: 'Банерів розміщено', type: 'number', default: 0 },
                    ]
                },
                {
                    title: "🏠 Об'єкти",
                    fields: [
                        { id: 'objects_received', label: "Отримано об'єктів", type: 'number', default: 0 },
                        { id: 'owner_meetings', label: 'Зустрічей з власниками', type: 'number', default: 0 },
                        { id: 'objects_taken', label: "Взято об'єктів в роботу", type: 'number', default: 0 },
                        { id: 'eks_signed', label: 'Підписано ЕКСів', type: 'number', default: 0 },
                    ]
                },
                {
                    title: '💰 Угоди',
                    fields: [
                        { id: 'deposits', label: 'Завдатки', type: 'number', default: 0 },
                        { id: 'deals', label: 'Угоди', type: 'number', default: 0 },
                        { id: 'commission_sum', label: 'Сума комісії $', type: 'number', default: 0 },
                    ]
                },
                {
                    title: '📝 Інше',
                    fields: [
                        { id: 'other_actions', label: 'Інші корисні дії', type: 'text', default: '', hint: 'Опишіть у довільній формі' },
                    ]
                }
            ]
        },
        commercial_invest: {
            sections: [
                {
                    title: '📥 Ліди та зустрічі',
                    fields: [
                        { id: 'leads_total', label: 'Отримано лідів всього', type: 'number', default: 0 },
                        { id: 'client_meetings', label: 'Зустрічей з клієнтом (в офісі/онлайн)', type: 'number', default: 0 },
                        { id: 'shows', label: 'Покази', type: 'number', default: 0 },
                    ]
                },
                {
                    title: '📞 Дзвінки',
                    fields: [
                        { id: 'outgoing_calls', label: 'Вихідних дзвінків', type: 'number', default: 0 },
                    ]
                },
                {
                    title: "🏠 Об'єкти",
                    fields: [
                        { id: 'objects_received', label: "Отримано об'єктів", type: 'number', default: 0 },
                        { id: 'objects_added', label: "Долучено об'єктів", type: 'number', default: 0 },
                    ]
                },
                {
                    title: '💰 Угоди',
                    fields: [
                        { id: 'deposits', label: 'Завдатки', type: 'number', default: 0 },
                        { id: 'deals', label: 'Угоди', type: 'number', default: 0 },
                        { id: 'commission_sum', label: 'Сума комісії $', type: 'number', default: 0 },
                    ]
                },
                {
                    title: '📝 Інше',
                    fields: [
                        { id: 'other_actions', label: 'Інші корисні дії', type: 'text', default: '', hint: 'Опишіть у довільній формі' },
                    ]
                }
            ]
        }
    }
};
