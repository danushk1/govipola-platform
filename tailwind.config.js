import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',
    content: [
        './resources/**/*.blade.php',
        './resources/**/*.js',
        './storage/framework/views/*.php',
    ],
    theme: {
        extend: {
            colors: {
                primary: {
                    50: '#f0fdf4',
                    100: '#dcfce7',
                    200: '#bbf7d0',
                    300: '#86efac',
                    400: '#4ade80',
                    500: '#22c55e',
                    600: '#16a34a',
                    700: '#2E7D32', // Govipola Deep Green
                    800: '#1b5e20',
                    900: '#0e3813',
                    950: '#071f0b',
                },
                gold: {
                    50: '#fefce8',
                    100: '#fef9c3',
                    200: '#fef08a',
                    300: '#fde047',
                    400: '#ecc94b',
                    500: '#C99A2E', // Govipola Earthy Gold
                    600: '#b7791f',
                    700: '#975a16',
                    800: '#744210',
                    900: '#553008',
                    950: '#361b04',
                },
                cream: {
                    50: '#ffffff',
                    100: '#FFFDF5', // Govipola Warm Cream
                    200: '#F7F3E3',
                    300: '#EAE3CC',
                },
                darkbg: {
                    800: '#1b241e',
                    900: '#121814',
                    950: '#0b100c',
                },
                soil: {
                    50: '#f7f6f2',
                    100: '#edebe4',
                    200: '#dbd6c7',
                    300: '#c5bda6',
                    400: '#aba083',
                    500: '#8e8266',
                    600: '#726750',
                    700: '#584f3e',
                    800: '#2d372e',
                    900: '#1b241e',
                    950: '#0f1511',
                },
                harvest: {
                    50: '#f0fdf4',
                    100: '#dcfce7',
                    200: '#bbf7d0',
                    300: '#86efac',
                    400: '#4ade80',
                    500: '#22c55e',
                    600: '#16a34a',
                    700: '#15803d',
                    800: '#166534',
                    900: '#14532d',
                    950: '#052e16',
                },
                mist: {
                    50: '#f8fafc',
                    100: '#f1f5f9',
                    200: '#e2e8f0',
                    300: '#cbd5e1',
                    400: '#94a3b8',
                    500: '#64748b',
                    600: '#475569',
                    700: '#334155',
                    800: '#1e293b',
                    900: '#0f172a',
                    950: '#020617',
                },
                amberglow: {
                    50: '#fffbeb',
                    100: '#fef3c7',
                    200: '#fde68a',
                    300: '#fcd34d',
                    400: '#fbbf24',
                    500: '#f59e0b',
                    600: '#d97706',
                    700: '#b45309',
                    800: '#92400e',
                    900: '#78350f',
                },
            },
            backgroundImage: {
                'field-gradient': 'linear-gradient(135deg, #0e3813 0%, #1b5e20 40%, #071f0b 100%)',
            },
            fontFamily: {
                sans: ['Inter', 'Noto Sans Sinhala', 'Noto Sans Tamil', 'system-ui', 'sans-serif'],
            },
            boxShadow: {
                glass: '0 8px 32px 0 rgba(0, 0, 0, 0.08)',
                'glass-dark': '0 8px 32px 0 rgba(0, 0, 0, 0.37)',
            },
        },
    },
    plugins: [forms],
};
