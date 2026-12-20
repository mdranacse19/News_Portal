<script setup lang="ts">
import { useFormGuard } from '@/composables/useUnsavedChanges';
import { Link, useForm } from '@inertiajs/vue3';
import Button from 'primevue/button';
import InputText from 'primevue/inputtext';
import Message from 'primevue/message';
import Textarea from 'primevue/textarea';
import Tree from 'primevue/tree';
import type { TreeNode } from 'primevue/treenode';
import { useToast } from '@/composables/useToast';
import { ref } from 'vue';
import { index as rolesIndex } from '@/routes/roles';

type Selection = Record<string, { checked: boolean; partialChecked: boolean }>;

type PermissionNode = TreeNode & { module_key?: string; description?: string };

const props = withDefaults(
    defineProps<{
        action: { url: string; method: 'post' | 'put' | 'patch' };
        allPermissions: PermissionNode[];
        initial?: { roleName: string; description: string | null };
        rolePermissions?: Selection;
        readOnly?: boolean;
        nameEditable?: boolean;
        submitLabel: string;
    }>(),
    {
        initial: () => ({ roleName: '', description: '' }),
        rolePermissions: () => ({}),
        readOnly: false,
        nameEditable: true,
    },
);

const toast = useToast();
const expandedKeys = ref<Record<string, boolean>>({});

const form = useForm<{
    roleName: string;
    description: string | null;
    permissions: Selection;
}>({
    roleName: props.initial.roleName,
    description: props.initial.description ?? '',
    permissions: { ...props.rolePermissions },
});

function submit(): void {
    if (props.readOnly) {
        return;
    }

    form.submit(props.action.method, props.action.url, {
        preserveScroll: true,
    });
}

function expandNode(node: PermissionNode): void {
    if (node.children?.length) {
        expandedKeys.value[String(node.key)] = true;
        node.children.forEach((child) => expandNode(child as PermissionNode));
    }
}

function expandAll(): void {
    props.allPermissions.forEach(expandNode);
    expandedKeys.value = { ...expandedKeys.value };
}

function collapseAll(): void {
    expandedKeys.value = {};
}

/**
 * Selecting any ability also grants the module's "access" ability,
 * otherwise the other abilities have no effect.
 */
function onSelect(node: PermissionNode): void {
    if (!node.module_key) {
        return;
    }

    const access = `${node.module_key}_access`;

    if (node.key !== access) {
        form.permissions[access] = { checked: true, partialChecked: false };
    }
}

function onUnselect(node: PermissionNode): void {
    if (!node.module_key || node.key !== `${node.module_key}_access`) {
        return;
    }

    const prefix = `${node.module_key}_`;
    const hasOthers = Object.keys(form.permissions).some(
        (key) => key.startsWith(prefix) && key !== node.key,
    );

    if (hasOthers) {
        toast.add({
            severity: 'warn',
            summary: 'Access required',
            detail: 'A module needs its "Access" permission while other permissions of that module are selected.',
            life: 6000,
        });
        form.permissions[String(node.key)] = {
            checked: true,
            partialChecked: false,
        };
    }
}

useFormGuard(form);
</script>

<template>
    <form class="space-y-6" @submit.prevent="submit">
        <Message v-if="readOnly" severity="info" :closable="false">
            The Developer role can do everything in the system. Its access
            cannot be changed.
        </Message>

        <div class="grid gap-4 md:grid-cols-2">
            <div class="space-y-1.5">
                <label for="role_name" class="text-sm font-medium"
                    >Role name</label
                >
                <InputText
                    id="role_name"
                    v-model="form.roleName"
                    class="w-full"
                    placeholder="e.g. Sports Desk Editor"
                    autocomplete="off"
                    :disabled="readOnly || !nameEditable"
                    :invalid="!!form.errors.roleName"
                />
                <Message
                    v-if="form.errors.roleName"
                    severity="error"
                    variant="simple"
                    size="small"
                    >{{ form.errors.roleName }}</Message
                >
            </div>

            <div class="space-y-1.5">
                <label for="role_description" class="text-sm font-medium"
                    >Description</label
                >
                <Textarea
                    id="role_description"
                    v-model="form.description"
                    class="w-full"
                    rows="1"
                    auto-resize
                    :disabled="readOnly"
                />
            </div>
        </div>

        <section class="admin-panel">
            <header class="admin-panel__head admin-panel__head--split">
                <div class="flex items-center gap-3">
                    <span class="admin-panel__badge"
                        ><i class="pi pi-shield"
                    /></span>
                    <div>
                        <h2>Permissions</h2>
                        <p>
                            Tick what people with this role may do. Ticking
                            anything in a section also ticks its Access box,
                            because they need to open the section first.
                        </p>
                    </div>
                </div>
                <div class="flex gap-2">
                    <Button
                        type="button"
                        icon="pi pi-plus"
                        size="small"
                        text
                        label="Expand all"
                        data-test="expand-all"
                        @click="expandAll"
                    />
                    <Button
                        type="button"
                        icon="pi pi-minus"
                        size="small"
                        text
                        label="Collapse all"
                        @click="collapseAll"
                    />
                </div>
            </header>
            <div class="admin-panel__body">
                <Tree
                    v-model:selection-keys="form.permissions"
                    v-model:expanded-keys="expandedKeys"
                    :value="allPermissions"
                    selection-mode="checkbox"
                    class="w-full p-0! select-none"
                    :class="{ 'pointer-events-none opacity-80': readOnly }"
                    @node-select="onSelect"
                    @node-unselect="onUnselect"
                >
                    <template #default="{ node }">
                        <span :class="{ 'font-semibold': node.children }">{{
                            node.label
                        }}</span>
                        <span
                            v-if="node.description"
                            class="ml-2 text-xs text-muted-foreground"
                            >{{ node.description }}</span
                        >
                    </template>
                </Tree>
                <Message
                    v-if="form.errors.permissions"
                    severity="error"
                    variant="simple"
                    size="small"
                    class="mt-2"
                    >{{ form.errors.permissions }}</Message
                >
            </div>
        </section>

        <div class="flex items-center gap-3">
            <Button
                v-if="!readOnly"
                type="submit"
                :label="submitLabel"
                icon="pi pi-check"
                :loading="form.processing"
                data-test="submit-role"
            />
            <Link :href="rolesIndex()">
                <Button type="button" label="Back" severity="secondary" text />
            </Link>
        </div>
    </form>
</template>
