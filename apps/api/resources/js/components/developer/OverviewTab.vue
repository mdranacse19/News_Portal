<script setup lang="ts">
import { useI18n } from '@/composables/useI18n';
import {
    consoleGet,
    consolePost,
    errorMessage,
    formatBytes,
} from '@/lib/developerApi';
import {
    maintenance as maintenanceRoute,
    overview as overviewRoute,
} from '@/routes/developer';
import { clear as clearCacheRoute } from '@/routes/developer/cache';
import Button from 'primevue/button';
import Message from 'primevue/message';
import Tag from 'primevue/tag';
import { useConfirm } from 'primevue/useconfirm';
import { useToast } from '@/composables/useToast';
import { computed, onMounted, ref } from 'vue';

const { t } = useI18n();
const toast = useToast();
const confirm = useConfirm();

const data = ref<Record<string, any> | null>(null);
const loading = ref(false);
const error = ref('');
const busy = ref(false);

const load = async () => {
    loading.value = true;
    error.value = '';

    try {
        data.value = await consoleGet(overviewRoute().url);
    } catch (e) {
        error.value = errorMessage(e);
    } finally {
        loading.value = false;
    }
};

const clearCaches = async () => {
    busy.value = true;

    try {
        await consolePost(clearCacheRoute().url);
        toast.add({
            severity: 'success',
            summary: t('Caches cleared'),
            life: 3000,
            group: 'br',
        });
        await load();
    } catch (e) {
        toast.add({
            severity: 'error',
            summary: t('Failed'),
            detail: errorMessage(e),
            life: 6000,
            group: 'br',
        });
    } finally {
        busy.value = false;
    }
};

const toggleMaintenance = () => {
    const enable = !data.value?.app?.maintenance;

    confirm.require({
        header: enable
            ? t('Enable maintenance mode')
            : t('Disable maintenance mode'),
        message: enable
            ? t(
                  'Everyone else will see the maintenance page. Your browser keeps access through a bypass link.',
              )
            : t('The application will be available to everyone again.'),
        acceptLabel: enable ? t('Enable') : t('Disable'),
        rejectLabel: t('Cancel'),
        accept: async () => {
            busy.value = true;

            try {
                const result = await consolePost<{
                    enabled: boolean;
                    bypass_url?: string;
                }>(maintenanceRoute().url, { enabled: enable });

                if (result.bypass_url) {
                    // Sets the bypass cookie, then Laravel redirects back to the app.
                    window.location.href = result.bypass_url;

                    return;
                }

                await load();
            } catch (e) {
                toast.add({
                    severity: 'error',
                    summary: t('Failed'),
                    detail: errorMessage(e),
                    life: 6000,
                    group: 'br',
                });
            } finally {
                busy.value = false;
            }
        },
    });
};

const yesNo = (value: unknown) => (value ? t('Yes') : t('No'));

const sections = computed(() => {
    const d = data.value;

    if (!d) {
        return [];
    }

    return [
        {
            title: t('Application'),
            icon: 'pi pi-server',
            rows: [
                [t('Environment'), d.app.env],
                [t('Debug mode'), yesNo(d.app.debug)],
                [t('URL'), d.app.url],
                [t('PHP'), d.app.php],
                [t('Laravel'), d.app.laravel],
                [t('Maintenance mode'), yesNo(d.app.maintenance)],
                [t('Config cached'), yesNo(d.app.config_cached)],
                [t('Routes cached'), yesNo(d.app.routes_cached)],
            ],
        },
        {
            title: t('Database'),
            icon: 'pi pi-database',
            rows: d.database
                ? [
                      [t('Driver'), d.database.driver],
                      [t('Database'), d.database.database],
                      [t('Host'), d.database.host ?? '—'],
                      [t('Version'), d.database.version ?? '—'],
                      [t('Tables'), d.database.tables],
                      [t('Size'), formatBytes(d.database.size)],
                      [
                          t('Pending migrations'),
                          d.database.pending_migrations ?? '—',
                      ],
                  ]
                : [[t('Status'), t('Unavailable')]],
        },
        {
            title: t('Queue & cache'),
            icon: 'pi pi-sync',
            rows: [
                [t('Queue connection'), d.queue?.connection ?? '—'],
                [t('Pending jobs'), d.queue?.pending ?? '—'],
                [t('Failed jobs'), d.queue?.failed ?? '—'],
                [t('Cache store'), d.cache.store],
                [t('Session driver'), d.cache.session],
            ],
        },
        {
            title: t('Storage'),
            icon: 'pi pi-folder',
            rows: [
                [t('Disk free'), formatBytes(d.disk?.free)],
                [t('Disk total'), formatBytes(d.disk?.total)],
                [t('Backups'), d.backups?.count ?? '—'],
                [
                    t('Latest backup'),
                    d.backups?.latest?.created_at
                        ? new Date(d.backups.latest.created_at).toLocaleString()
                        : '—',
                ],
                [
                    t('Log files'),
                    `${d.logs?.count ?? '—'} (${formatBytes(d.logs?.size)})`,
                ],
            ],
        },
        {
            title: t('AI assistant (30 days)'),
            icon: 'pi pi-sparkles',
            rows: d.ai
                ? [
                      [
                          t('Status'),
                          d.ai.enabled ? t('Enabled') : t('Disabled'),
                      ],
                      [
                          t('Provider'),
                          `${d.ai.provider}${d.ai.model ? ` (${d.ai.model})` : ''}`,
                      ],
                      [
                          t('Requests'),
                          `${d.ai.requests} (${d.ai.failed} ${t('failed')})`,
                      ],
                      [
                          t('Tokens in / out'),
                          `${d.ai.input_tokens} / ${d.ai.output_tokens}`,
                      ],
                      [
                          t('Daily limit per user'),
                          d.ai.daily_limit || t('None'),
                      ],
                      ...Object.entries(
                          d.ai.by_tool as Record<string, number>,
                      ).map(([tool, total]) => [
                          `${t('Tool')}: ${tool}`,
                          total,
                      ]),
                      ...(
                          d.ai.top_users as { name: string; total: number }[]
                      ).map((user) => [
                          `${t('User')}: ${user.name}`,
                          user.total,
                      ]),
                  ]
                : [[t('Status'), t('Unavailable')]],
        },
        {
            title: t('Console settings'),
            icon: 'pi pi-sliders-h',
            rows: [
                [
                    t('SQL writes'),
                    d.tools.sql_write_enabled ? t('Enabled') : t('Disabled'),
                ],
                [t('SQL row limit'), d.tools.sql_max_rows],
                [
                    t('SQL timeout'),
                    `${Math.round(d.tools.sql_timeout_ms / 1000)} s`,
                ],
                [
                    t('Database import'),
                    d.tools.db_import_enabled ? t('Enabled') : t('Disabled'),
                ],
                [t('Upload limit'), `${d.tools.db_upload_max_mb} MB`],
                [
                    t('Account switch time limit'),
                    `${d.tools.impersonation_ttl_minutes} min`,
                ],
                [
                    t('Daily backup'),
                    d.tools.daily_backup ? t('Enabled') : t('Disabled'),
                ],
            ],
        },
    ];
});

onMounted(load);
</script>

<template>
    <div class="flex flex-col gap-4">
        <div class="flex flex-wrap items-center gap-2">
            <Button
                :label="t('Refresh')"
                icon="pi pi-refresh"
                size="small"
                severity="secondary"
                :loading="loading"
                @click="load"
            />
            <Button
                :label="t('Clear all caches')"
                icon="pi pi-eraser"
                size="small"
                severity="secondary"
                :loading="busy"
                @click="clearCaches"
            />
            <Button
                v-if="data"
                :label="
                    data.app.maintenance
                        ? t('Disable maintenance mode')
                        : t('Enable maintenance mode')
                "
                :icon="data.app.maintenance ? 'pi pi-play' : 'pi pi-pause'"
                size="small"
                :severity="data.app.maintenance ? 'success' : 'warn'"
                :loading="busy"
                @click="toggleMaintenance"
            />
            <Tag
                v-if="data?.app.maintenance"
                severity="warn"
                :value="t('Maintenance mode is on')"
            />
        </div>

        <Message v-if="error" severity="error" :closable="false">{{
            error
        }}</Message>

        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            <section
                v-for="section in sections"
                :key="section.title"
                class="admin-panel"
            >
                <header class="admin-panel__head">
                    <span class="admin-panel__badge"
                        ><i :class="section.icon"
                    /></span>
                    <h2>{{ section.title }}</h2>
                </header>
                <div class="admin-panel__body">
                    <dl
                        class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1.5 text-sm"
                    >
                        <template
                            v-for="[label, value] in section.rows"
                            :key="label"
                        >
                            <dt class="text-muted-foreground">{{ label }}</dt>
                            <dd
                                class="truncate text-right font-medium"
                                :title="String(value)"
                            >
                                {{ value }}
                            </dd>
                        </template>
                    </dl>
                </div>
            </section>
        </div>
    </div>
</template>
