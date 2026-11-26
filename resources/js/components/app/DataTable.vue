<script setup lang="ts" generic="TData">
import { FlexRender, getCoreRowModel, useVueTable } from '@tanstack/vue-table';
import type { ColumnDef } from '@tanstack/vue-table';
import EmptyState from '@/components/app/EmptyState.vue';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { isAreaClick } from '@/lib/row-click';

/**
 * Tabel data (TanStack + shadcn-vue). Paginasi & filter dilakukan di server;
 * pasangkan dengan <PaginationBar> untuk data hasil ->paginate().
 *
 * Kolom rata kanan: set `meta: { align: 'right' }` pada ColumnDef.
 *
 * `rowAction`: klik di area mana pun pada baris menjalankannya. Baris tetap
 * harus punya tombol/tautan untuk aksi yang sama (pengguna keyboard).
 *
 * Slot `card` ({ row }): bila diisi, ruang yang lebih sempit dari 60rem (960 px)
 * menampilkan kartu itu alih-alih tabel yang harus digeser ke samping.
 */
const props = withDefaults(
    defineProps<{
        columns: ColumnDef<TData, unknown>[];
        data: TData[];
        emptyText?: string;
        rowAction?: (row: TData) => void;
    }>(),
    { emptyText: 'Belum ada data.' },
);

const table = useVueTable({
    get data() {
        return props.data;
    },
    get columns() {
        return props.columns;
    },
    getCoreRowModel: getCoreRowModel(),
    manualPagination: true,
});

function onRowClick(event: MouseEvent, row: TData): void {
    if (props.rowAction && isAreaClick(event)) props.rowAction(row);
}

const alignClass = (meta: unknown): string =>
    (meta as { align?: string } | undefined)?.align === 'right'
        ? 'text-right'
        : '';
</script>

<template>
    <div :class="$slots.card ? '@container' : ''">
        <template v-if="$slots.card">
            <ul
                v-if="table.getRowModel().rows.length"
                class="grid grid-cols-1 gap-3 @2xl:grid-cols-2 @min-[60rem]:hidden"
            >
                <li
                    v-for="row in table.getRowModel().rows"
                    :key="row.id"
                    class="min-w-0"
                >
                    <slot name="card" :row="row.original" />
                </li>
            </ul>
            <EmptyState v-else class="@min-[60rem]:hidden" :title="emptyText" />
        </template>
        <div
            class="overflow-x-auto"
            :class="$slots.card ? 'hidden @min-[60rem]:block' : ''"
        >
            <Table>
                <TableHeader>
                    <TableRow
                        v-for="headerGroup in table.getHeaderGroups()"
                        :key="headerGroup.id"
                    >
                        <TableHead
                            v-for="header in headerGroup.headers"
                            :key="header.id"
                            class="text-[11px] font-bold tracking-wide whitespace-nowrap text-muted-foreground uppercase"
                            :class="alignClass(header.column.columnDef.meta)"
                        >
                            <FlexRender
                                v-if="!header.isPlaceholder"
                                :render="header.column.columnDef.header"
                                :props="header.getContext()"
                            />
                        </TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <template v-if="table.getRowModel().rows.length">
                        <TableRow
                            v-for="row in table.getRowModel().rows"
                            :key="row.id"
                            :class="rowAction ? 'cursor-pointer' : ''"
                            :data-clickable="rowAction ? '' : undefined"
                            @click="onRowClick($event, row.original)"
                        >
                            <TableCell
                                v-for="cell in row.getVisibleCells()"
                                :key="cell.id"
                                :class="alignClass(cell.column.columnDef.meta)"
                            >
                                <FlexRender
                                    :render="cell.column.columnDef.cell"
                                    :props="cell.getContext()"
                                />
                            </TableCell>
                        </TableRow>
                    </template>
                    <TableRow v-else>
                        <TableCell :colspan="columns.length">
                            <EmptyState :title="emptyText" />
                        </TableCell>
                    </TableRow>
                </TableBody>
                <slot name="footer" />
            </Table>
        </div>
    </div>
</template>
