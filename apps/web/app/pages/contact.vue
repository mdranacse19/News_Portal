<script setup lang="ts">
import { FetchError } from 'ofetch';

const { t, locale } = useI18n();
const loader = useLoader();
const { $api } = useNuxtApp();
const site = useSite();

useStaticSeo({ title: () => t('contact.title'), description: () => t('contact.intro') });

const form = reactive({ name: '', email: '', phone: '', subject: '', message: '', website: '' });
const errors = ref<Record<string, string[]>>({});
const status = ref<'idle' | 'sending' | 'sent' | 'failed'>('idle');
const notice = ref('');

const fields = computed(() => [
    { name: 'name' as const, label: t('contact.name'), type: 'text', autocomplete: 'name', required: true },
    { name: 'email' as const, label: t('contact.email'), type: 'email', autocomplete: 'email', required: true },
    { name: 'phone' as const, label: t('contact.phone'), type: 'tel', autocomplete: 'tel', required: false },
    { name: 'subject' as const, label: t('contact.subject'), type: 'text', autocomplete: 'off', required: false },
]);

const hours = computed(() => site.value?.contact.hours_localized?.[locale.value] || site.value?.contact.hours || null);
const messages = ref<Record<string, string>>({});

/** Specific, translated messages before anything is sent. */
function check(): boolean {
    const found: Record<string, string> = {};

    for (const field of fields.value) {
        if (field.required && !form[field.name].trim()) {
            found[field.name] = t('contact.required');
        }
    }

    if (form.email.trim() && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.email.trim())) {
        found.email = t('contact.badEmail');
    }

    if (form.message.trim().length < 10) {
        found.message = form.message.trim() ? t('contact.tooShort') : t('contact.required');
    }

    messages.value = found;
    errors.value = Object.fromEntries(Object.keys(found).map((key) => [key, [found[key]!]]));

    return Object.keys(found).length === 0;
}

function messageFor(field: string): string {
    return messages.value[field] ?? t('contact.invalid');
}

async function submit() {
    if (!check()) {
        status.value = 'failed';
        notice.value = '';

        return;
    }

    status.value = 'sending';
    errors.value = {};

    try {
        const response = await $api<{ message: string }>('/contact', {
            method: 'POST',
            body: { ...form, locale: locale.value },
        });

        notice.value = response.message;
        status.value = 'sent';
        Object.assign(form, { name: '', email: '', phone: '', subject: '', message: '', website: '' });
    } catch (exception) {
        status.value = 'failed';

        if (exception instanceof FetchError && exception.statusCode === 422) {
            errors.value = exception.data?.errors ?? {};
            messages.value = {};
            notice.value = '';
        } else if (exception instanceof FetchError && exception.statusCode === 429) {
            notice.value = t('contact.tooMany');
        } else {
            notice.value = t('contact.failed');
        }
    }
}
</script>

<template>
    <div class="container-news py-6 md:py-10">
        <div class="mx-auto max-w-2xl">
            <h1 class="headline section-title text-3xl md:text-4xl" data-test="page-title">{{ t('contact.title') }}</h1>
            <p class="mt-4 text-lg text-ink-soft">{{ t('contact.intro') }}</p>

            <section
                v-if="site && (site.contact.chat_url || hours || site.contact.email || site.contact.phone)"
                class="mt-6 border border-rule p-4"
                :aria-label="t('contact.reachUs')"
                data-test="contact-channels"
            >
                <h2 class="text-sm font-semibold tracking-wide uppercase">{{ t('contact.reachUs') }}</h2>
                <a
                    v-if="site.contact.chat_url"
                    :href="site.contact.chat_url"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="mt-2 inline-block font-semibold text-brand underline"
                    data-test="contact-chat"
                >
                    {{ t('contact.chat') }}
                </a>
                <p v-if="site.contact.email" class="mt-2 text-sm">
                    {{ t('contact.email') }}:
                    <a :href="`mailto:${site.contact.email}`" class="font-semibold text-brand underline">{{ site.contact.email }}</a>
                </p>
                <p v-if="site.contact.phone" class="mt-1 text-sm">
                    {{ t('contact.phone') }}:
                    <a :href="`tel:${site.contact.phone.replace(/\s+/g, '')}`" class="font-semibold text-brand underline">{{ site.contact.phone }}</a>
                </p>
                <p v-if="hours" class="mt-2 text-sm text-ink-soft">{{ t('contact.hours', { hours }) }}</p>
            </section>

            <p
                v-if="notice"
                class="mt-6 border-s-4 px-4 py-3"
                :class="status === 'sent' ? 'border-[#1a7f37] bg-[#e9f6ec] text-[#14532d]' : 'border-brand bg-brand-tint text-brand-dark'"
                role="status"
                data-test="contact-notice"
            >
                {{ notice }}
            </p>

            <form class="mt-8 space-y-5" novalidate data-test="contact-form" @submit.prevent="submit">
                <p class="text-sm text-ink-soft">{{ t('contact.requiredNote') }}</p>
                <div class="grid gap-5 sm:grid-cols-2">
                    <div v-for="field in fields" :key="field.name">
                        <label :for="`contact-${field.name}`" class="mb-1.5 block text-sm font-semibold">
                            {{ field.label }}<span v-if="field.required" class="text-brand" aria-hidden="true"> *</span>
                        </label>
                        <input
                            :id="`contact-${field.name}`"
                            v-model="form[field.name]"
                            :name="field.name"
                            :type="field.type"
                            :autocomplete="field.autocomplete"
                            :required="field.required"
                            :aria-invalid="errors[field.name] ? 'true' : undefined"
                            :aria-describedby="errors[field.name] ? `contact-${field.name}-error` : undefined"
                            class="w-full border bg-paper px-3 py-2.5 outline-none focus:border-brand focus:ring-2 focus:ring-brand/30"
                            :class="errors[field.name] ? 'border-brand' : 'border-ink-soft/40'"
                        >
                        <p v-if="errors[field.name]" :id="`contact-${field.name}-error`" class="mt-1 text-sm text-brand">
                            {{ messageFor(field.name) }}
                        </p>
                    </div>
                </div>

                <div>
                    <label for="contact-message" class="mb-1.5 block text-sm font-semibold">
                        {{ t('contact.message') }}<span class="text-brand" aria-hidden="true"> *</span>
                    </label>
                    <textarea
                        id="contact-message"
                        v-model="form.message"
                        name="message"
                        rows="7"
                        required
                        minlength="10"
                        maxlength="5000"
                        :aria-invalid="errors.message ? 'true' : undefined"
                        :aria-describedby="errors.message ? 'contact-message-error' : undefined"
                        class="w-full border bg-paper px-3 py-2.5 outline-none focus:border-brand focus:ring-2 focus:ring-brand/30"
                        :class="errors.message ? 'border-brand' : 'border-ink-soft/40'"
                    />
                    <p v-if="errors.message" id="contact-message-error" class="mt-1 text-sm text-brand">{{ messageFor('message') }}</p>
                </div>

                <div class="absolute -left-[9999px]" aria-hidden="true">
                    <label for="contact-website">{{ t('contact.website') }}</label>
                    <input id="contact-website" v-model="form.website" name="website" type="text" tabindex="-1" autocomplete="off" >
                </div>

                <button
                    type="submit"
                    class="inline-flex items-center gap-2 bg-brand px-6 py-3 font-semibold text-white transition-colors hover:bg-brand-dark disabled:opacity-60"
                    :disabled="status === 'sending'"
                >
                    <LoaderSpinner v-if="status === 'sending' && loader.actionSpinner.value" size="xs" :label="t('contact.sending')" />
                    {{ status === 'sending' ? t('contact.sending') : t('contact.send') }}
                </button>
            </form>
        </div>
    </div>
</template>
