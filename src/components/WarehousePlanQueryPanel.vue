<template>
  <div v-if="visible" class="warehouse-plan-query-panel">
    <el-card class="data-table-card plan-query-card">
      <template #header>
        <div class="card-header">
          <span>{{ warehouseName }}计划查询（{{ pagination.total }}）</span>
          <el-button type="primary" text :loading="loading" @click="handleSearch">查询</el-button>
        </div>
      </template>

      <div class="query-toolbar">
        <el-input
          v-model="filters.productKeyword"
          size="small"
          class="query-input"
          clearable
          placeholder="商品编码"
        />
        <el-input-number
          v-model="filters.quantityMin"
          size="small"
          :controls="false"
          :min="0"
          class="query-number"
          placeholder="计划数量最小值"
        />
        <el-input-number
          v-model="filters.quantityMax"
          size="small"
          :controls="false"
          :min="0"
          class="query-number"
          placeholder="计划数量最大值"
        />
        <el-input-number
          v-model="filters.volumeMin"
          size="small"
          :controls="false"
          :min="0"
          class="query-number"
          placeholder="计划方数最小值"
        />
        <el-input-number
          v-model="filters.volumeMax"
          size="small"
          :controls="false"
          :min="0"
          class="query-number"
          placeholder="计划方数最大值"
        />
        <el-button size="small" @click="handleReset">重置</el-button>
      </div>

      <el-table :data="rows" v-loading="loading" stripe max-height="380">
        <el-table-column prop="snapshotDate" label="日期" width="120" />
        <el-table-column prop="productCode" label="商品编码" min-width="160" />
        <el-table-column prop="planQuantity" label="计划数量" min-width="120" align="right">
          <template #default="{ row }">
            {{ formatNumber(row.planQuantity) }}
          </template>
        </el-table-column>
        <el-table-column prop="planVolume" label="计划方数" min-width="120" align="right">
          <template #default="{ row }">
            {{ formatNumber(row.planVolume, 2) }}
          </template>
        </el-table-column>
      </el-table>

      <el-empty v-if="!loading && pagination.total === 0" description="暂无计划数据，请先执行“同步回货计划（全部仓）”" />

      <div class="table-pagination">
        <el-pagination
          :current-page="pagination.page"
          :page-size="pagination.pageSize"
          :total="pagination.total"
          layout="prev, pager, next, total"
          size="small"
          @current-change="handlePageChange"
        />
      </div>
    </el-card>
  </div>
</template>

<script setup>
import { reactive, ref, watch } from 'vue'
import { ElMessage } from 'element-plus'
import { getWuhanArrivalQueries } from '../api/wuhanArrival.js'

const props = defineProps({
  warehouseCode: {
    type: String,
    required: true
  },
  warehouseName: {
    type: String,
    default: ''
  },
  visible: {
    type: Boolean,
    default: false
  },
  externalRefreshToken: {
    type: Number,
    default: 0
  }
})

const loading = ref(false)
const rows = ref([])

const filters = reactive({
  productKeyword: '',
  quantityMin: null,
  quantityMax: null,
  volumeMin: null,
  volumeMax: null,
  page: 1,
  pageSize: 20
})

const pagination = reactive({
  total: 0,
  page: 1,
  pageSize: 20
})

async function loadData(resetPage = false) {
  if (resetPage) {
    filters.page = 1
  }

  loading.value = true
  try {
    const payload = await getWuhanArrivalQueries({
      query_type: 'plan',
      warehouse_code: props.warehouseCode,
      product_keyword: filters.productKeyword || undefined,
      quantity_min: filters.quantityMin,
      quantity_max: filters.quantityMax,
      volume_min: filters.volumeMin,
      volume_max: filters.volumeMax,
      page: filters.page,
      page_size: filters.pageSize
    })

    rows.value = Array.isArray(payload?.list) ? payload.list : []
    const nextPagination = payload?.pagination || {}
    pagination.total = Number(nextPagination.total || 0)
    pagination.page = Number(nextPagination.page || filters.page || 1)
    pagination.pageSize = Number(nextPagination.pageSize || filters.pageSize || 20)
    filters.page = pagination.page
    filters.pageSize = pagination.pageSize
  } catch (error) {
    ElMessage.error(error.message || '计划查询失败')
  } finally {
    loading.value = false
  }
}

function handleSearch() {
  loadData(true)
}

function handleReset() {
  filters.productKeyword = ''
  filters.quantityMin = null
  filters.quantityMax = null
  filters.volumeMin = null
  filters.volumeMax = null
  filters.page = 1
  loadData(true)
}

function handlePageChange(page) {
  filters.page = Number(page || 1)
  loadData(false)
}

watch(
  () => props.visible,
  (visible) => {
    if (visible) {
      loadData(true)
    }
  },
  { immediate: true }
)

watch(
  () => props.externalRefreshToken,
  () => {
    if (props.visible) {
      loadData(true)
    }
  }
)

watch(
  () => props.warehouseCode,
  () => {
    if (props.visible) {
      handleReset()
    }
  }
)

function formatNumber(value, decimals = 0) {
  const parsed = Number(value)
  if (!Number.isFinite(parsed)) return '0'

  return parsed.toLocaleString('zh-CN', {
    minimumFractionDigits: decimals,
    maximumFractionDigits: decimals
  })
}
</script>

<style scoped>
.warehouse-plan-query-panel {
  margin-top: 16px;
}

.plan-query-card {
  width: 100%;
}

.query-toolbar {
  margin-bottom: 12px;
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  align-items: center;
}

.query-input {
  width: 180px;
}

.query-number {
  width: 160px;
}

.table-pagination {
  margin-top: 12px;
  display: flex;
  justify-content: flex-end;
}

.card-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
}

@media (max-width: 900px) {
  .query-input,
  .query-number {
    width: 100%;
  }
}
</style>
