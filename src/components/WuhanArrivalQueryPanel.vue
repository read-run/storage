<template>
  <div v-if="visible" class="wuhan-arrival-query-panel">
    <el-card class="data-table-card arrival-query-card">
      <template #header>
        <div class="card-header">
          <span>实际到货情况查询（{{ actualState.pagination.total }}）</span>
          <el-button type="primary" text @click="handleSearch">查询</el-button>
        </div>
      </template>

      <div class="query-toolbar">
        <el-select
          v-model="actualState.filters.snapshotDate"
          size="small"
          class="query-date"
          clearable
          filterable
          placeholder="日期"
        >
          <el-option
            v-for="date in actualState.availableDates"
            :key="`actual-date-${date}`"
            :label="date"
            :value="date"
          />
        </el-select>
        <el-input
          v-model="actualState.filters.productKeyword"
          size="small"
          class="query-input"
          clearable
          placeholder="商品编码"
        />
        <el-input
          v-model="actualState.filters.departmentKeyword"
          size="small"
          class="query-input"
          clearable
          placeholder="部门"
        />
        <el-input-number v-model="actualState.filters.quantityMin" size="small" :min="0" :controls="false" placeholder="数量最小值" />
        <el-input-number v-model="actualState.filters.quantityMax" size="small" :min="0" :controls="false" placeholder="数量最大值" />
        <el-input-number v-model="actualState.filters.volumeMin" size="small" :min="0" :controls="false" placeholder="方数最小值" />
        <el-input-number v-model="actualState.filters.volumeMax" size="small" :min="0" :controls="false" placeholder="方数最大值" />
        <el-button size="small" @click="handleReset">重置</el-button>
      </div>

      <el-table :data="actualState.rows" v-loading="actualState.loading" stripe max-height="380">
        <el-table-column prop="snapshotDate" label="日期" width="120" />
        <el-table-column prop="productCode" label="商品编码" min-width="140" />
        <el-table-column prop="department" label="部门" min-width="120" />
        <el-table-column prop="actualQuantity" label="实际数量" min-width="120" align="right">
          <template #default="{ row }">{{ formatNumber(row.actualQuantity) }}</template>
        </el-table-column>
        <el-table-column prop="actualVolume" label="实际方数" min-width="120" align="right">
          <template #default="{ row }">{{ formatNumber(row.actualVolume, 2) }}</template>
        </el-table-column>
      </el-table>

      <div class="table-pagination">
        <el-pagination
          :current-page="actualState.pagination.page"
          :page-size="actualState.pagination.pageSize"
          :total="actualState.pagination.total"
          layout="prev, pager, next, total"
          size="small"
          @current-change="handlePageChange"
        />
      </div>
    </el-card>
  </div>
</template>

<script setup>
import { reactive, watch } from 'vue'
import { ElMessage } from 'element-plus'
import { getWuhanArrivalQueries } from '../api/wuhanArrival.js'

const props = defineProps({
  visible: {
    type: Boolean,
    default: false
  },
  defaultDate: {
    type: String,
    default: ''
  },
  externalRefreshToken: {
    type: Number,
    default: 0
  }
})

function createFilters(defaultDate = '') {
  return {
    snapshotDate: defaultDate || '',
    productKeyword: '',
    departmentKeyword: '',
    quantityMin: null,
    quantityMax: null,
    volumeMin: null,
    volumeMax: null,
    page: 1,
    pageSize: 20
  }
}

function createState(defaultDate = '') {
  return {
    loading: false,
    rows: [],
    availableDates: [],
    selectedDate: '',
    filters: createFilters(defaultDate),
    pagination: {
      total: 0,
      page: 1,
      pageSize: 20
    }
  }
}

const actualState = reactive(createState(props.defaultDate))

async function loadState(resetPage = false) {
  if (resetPage) {
    actualState.filters.page = 1
  }

  actualState.loading = true
  try {
    const payload = await getWuhanArrivalQueries({
      query_type: 'actual',
      warehouse_code: 'wuhan',
      snapshot_date: actualState.filters.snapshotDate || undefined,
      product_keyword: actualState.filters.productKeyword || undefined,
      department_keyword: actualState.filters.departmentKeyword || undefined,
      quantity_min: actualState.filters.quantityMin,
      quantity_max: actualState.filters.quantityMax,
      volume_min: actualState.filters.volumeMin,
      volume_max: actualState.filters.volumeMax,
      page: actualState.filters.page,
      page_size: actualState.filters.pageSize
    })

    actualState.rows = Array.isArray(payload?.list) ? payload.list : []
    actualState.availableDates = Array.isArray(payload?.availableDates) ? payload.availableDates : []
    actualState.selectedDate = payload?.selectedDate || ''
    actualState.pagination = payload?.pagination || {
      total: 0,
      page: actualState.filters.page,
      pageSize: actualState.filters.pageSize
    }

    actualState.filters.page = Number(actualState.pagination.page || 1)
    actualState.filters.pageSize = Number(actualState.pagination.pageSize || actualState.filters.pageSize || 20)
    if (!actualState.filters.snapshotDate && actualState.selectedDate) {
      actualState.filters.snapshotDate = actualState.selectedDate
    }
  } catch (error) {
    ElMessage.error(error.message || '查询失败')
  } finally {
    actualState.loading = false
  }
}

function handleSearch() {
  loadState(true)
}

function handleReset() {
  const fallbackDate = actualState.selectedDate || props.defaultDate || ''
  actualState.filters = createFilters(fallbackDate)
  loadState(true)
}

function handlePageChange(page) {
  actualState.filters.page = Number(page || 1)
  loadState(false)
}

watch(
  () => props.visible,
  (visible) => {
    if (visible) {
      loadState(true)
    }
  },
  { immediate: true }
)

watch(
  () => props.defaultDate,
  (value) => {
    if (!props.visible) return
    actualState.filters.snapshotDate = value || ''
    actualState.filters.page = 1
    loadState(true)
  }
)

watch(
  () => props.externalRefreshToken,
  () => {
    if (props.visible) {
      loadState(true)
    }
  }
)

function formatNumber(value, decimals = 0) {
  const parsed = Number(value)
  if (!Number.isFinite(parsed)) return '0'

  if (decimals > 0) {
    return parsed.toLocaleString('zh-CN', {
      minimumFractionDigits: decimals,
      maximumFractionDigits: decimals
    })
  }
  return parsed.toLocaleString('zh-CN')
}
</script>

<style scoped>
.wuhan-arrival-query-panel {
  display: flex;
  flex-direction: column;
  gap: 16px;
  margin-top: 16px;
}

.arrival-query-card {
  width: 100%;
}

.query-toolbar {
  display: grid;
  grid-template-columns: 150px 140px 140px repeat(4, 120px) 80px;
  gap: 8px;
  margin-bottom: 10px;
}

.query-date,
.query-input {
  width: 100%;
}

.table-pagination {
  margin-top: 10px;
  display: flex;
  justify-content: flex-end;
}

@media (max-width: 1400px) {
  .query-toolbar {
    grid-template-columns: repeat(3, minmax(120px, 1fr));
  }
}
</style>
