<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { useDebounceFn } from '@vueuse/core';
import { Search } from 'lucide-vue-next';
import { Input } from '@/components/ui/input';

type ClientSearchItem = {
    id: number;
    name: string;
    credentials_count?: number;
};

const props = withDefaults(
    defineProps<{
        modelValue?: string;
        placeholder?: string;
        endpoint?: string;
        perPage?: number;
        minChars?: number;
        disabled?: boolean;
    }>(),
    {
        placeholder: 'Search clients…',
        endpoint: '/api/v1/clients',
        perPage: 10,
        minChars: 2,
        disabled: false,
    },
);

const emit = defineEmits<{
    (e: 'update:modelValue', value: string): void;
    (e: 'select', client: ClientSearchItem): void;
}>();

const query = computed<string>({
    get: () => props.modelValue ?? '',
    set: (value) => emit('update:modelValue', value),
});

const isOpen = ref(false);
const isLoading = ref(false);
const error = ref<string | null>(null);
const results = ref<ClientSearchItem[]>([]);

const canSearch = computed(() => query.value.trim().length >= props.minChars);

const fetchResults = async (): Promise<void> => {
    if (!canSearch.value) {
        results.value = [];
        isOpen.value = false;
        error.value = null;
        return;
    }

    isLoading.value = true;
    error.value = null;

    try {
        const url = new URL(props.endpoint, window.location.origin);
        url.searchParams.set('search', query.value.trim());
        url.searchParams.set('per_page', String(props.perPage));

        const response = await fetch(url.toString(), {
            headers: { Accept: 'application/json' },
        });

        if (!response.ok) {
            throw new Error(`Request failed: ${response.status}`);
        }

        const json = (await response.json()) as { data?: ClientSearchItem[] };
        results.value = Array.isArray(json.data) ? json.data : [];
        isOpen.value = true;
    } catch {
        results.value = [];
        isOpen.value = true;
        error.value = 'Failed to search clients';
    } finally {
        isLoading.value = false;
    }
};

const debouncedFetch = useDebounceFn(fetchResults, 250);

watch(
    () => query.value,
    () => {
        if (props.disabled) return;
        debouncedFetch();
    },
);

const selectClient = (client: ClientSearchItem): void => {
    emit('select', client);
    query.value = client.name;
    isOpen.value = false;
};
</script>

<template>
    <div class="relative w-full">
        <div
            class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-muted-foreground"
        >
            <Search class="size-4" />
        </div>

        <Input
            v-model="query"
            :disabled="disabled"
            :placeholder="placeholder"
            class="pl-9 pr-10"
            @focus="canSearch ? (isOpen = true) : null"
            @keydown.esc="isOpen = false"
        />

        <div
            class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-muted-foreground"
        >
            <span v-if="isLoading" class="text-xs">Loading…</span>  
        </div>

        <div
            v-if="isOpen"
            class="absolute z-50 mt-2 w-full overflow-hidden rounded-md border border-input bg-background shadow-lg"
        >
            <div v-if="!canSearch" class="px-3 py-2 text-sm text-muted-foreground">
                Type at least {{ minChars }} characters
            </div>

            <div v-else-if="error" class="px-3 py-2 text-sm text-destructive">
                {{ error }}
            </div>

            <div
                v-else-if="results.length === 0"
                class="px-3 py-2 text-sm text-muted-foreground"
            >
                No clients found
            </div>

            <button
                v-for="client in results"
                :key="client.id"
                type="button"
                class="flex w-full items-center justify-between gap-4 px-3 py-2 text-left text-sm hover:bg-accent hover:text-accent-foreground"
                @click="selectClient(client)"
            >
                <span class="truncate font-medium">{{ client.name }}</span>
                <span
                    v-if="typeof client.credentials_count === 'number'"
                    class="shrink-0 text-xs text-muted-foreground"
                >
                    {{ client.credentials_count }}
                </span>
            </button>
        </div>
    </div>
</template>

