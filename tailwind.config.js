import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/*
 * Option A — Modern Teal (Soft Minimal SaaS): Primary #0F766E, Soft #CCFBF1, Background #F8FAFC, Text #1E293B, Accent amber #F59E0B
 * យើងប្តូរ (remap) ឈ្មោះពណ៌ដែលមានស្រាប់ ដូច្នេះ view ទាំងអស់ប្តូរពណ៌ដោយមិនបាច់កែម្តងមួយៗ៖
 *   indigo-* → teal (ពណ៌ម៉ាក)      slate-* / gray-* → ប្រផេះ charcoal-teal
 *   violet-* → emerald (ពណ៌ទីពីរក្នុង gradient)
 */
const neutral = {
    50:  '#F8FAFC', // ផ្ទៃទំព័រ (Option A — Background)
    100: '#F1F5F9',
    200: '#E2E8F0', // បន្ទាត់ (Border)
    300: '#CBD5E1',
    400: '#94A3B8', // អក្សរស្រាល
    500: '#64748B', // អក្សរទីពីរ (Text secondary)
    600: '#475569',
    700: '#334155',
    800: '#1E293B', // អក្សរចម្បង (Text primary) — ជំនួសខ្មៅសុទ្ធ
    900: '#172033', // ចំណងជើង
    950: '#0F172A',
};

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',

    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                // រក្សា Inter + Noto Sans Khmer សម្រាប់អក្សរខ្មែរ
                sans: ['Inter', 'Noto Sans Khmer', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                indigo: {
                    50:  '#F0FDFA', // ផ្ទៃស្រាល / tag
                    100: '#CCFBF1',
                    200: '#99F6E4',
                    300: '#5EEAD4',
                    400: '#2DD4BF',
                    500: '#14B8A6',
                    600: '#0F766E', // Primary — ប៊ូតុង
                    700: '#115E59', // Primary hover
                    800: '#134E4A',
                    900: '#123F3C',
                    950: '#042F2E',
                },
                violet: {
                    50:  '#ECFDF5',
                    100: '#D1FAE5',
                    200: '#A7F3D0',
                    300: '#6EE7B7',
                    400: '#34D399',
                    500: '#10B981',
                    600: '#059669',
                    700: '#047857',
                    800: '#065F46',
                    900: '#064E3B',
                    950: '#022C22',
                },
                slate: neutral,
                gray: neutral,
            },
        },
    },

    plugins: [forms],
};
