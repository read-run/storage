<template>
  <div class="warehouse-menu">
    <div class="menu-header">
      <h3>库容管理</h3>
    </div>

    <el-menu
      :default-active="activeMenuKey || activeWarehouse"
      class="warehouse-menu-list"
      @select="handleWarehouseSelect"
    >
      <el-menu-item
        v-for="warehouse in warehouses"
        :key="warehouse.code"
        :index="warehouse.code"
      >
        <el-icon><OfficeBuilding /></el-icon>
        <span>{{ warehouse.name }}</span>
      </el-menu-item>
      <el-menu-item
        v-if="showSummaryEntry"
        index="capacity-summary"
        class="summary-menu-item"
      >
        <el-icon><PieChart /></el-icon>
        <span>库容汇总</span>
      </el-menu-item>
      <el-menu-item
        v-if="showSyncConfigEntry && !viewOnly"
        index="sync-config-management"
        class="sync-config-menu-item"
      >
        <el-icon><Setting /></el-icon>
        <span>同步配置管理</span>
      </el-menu-item>
    </el-menu>

    <div v-if="viewOnly" class="view-only-tip">
      查看版：仅展示页面数据，已禁用同步和配置管理。
    </div>
  </div>
</template>

<script setup>
import { OfficeBuilding, PieChart, Setting } from '@element-plus/icons-vue'

const props = defineProps({
  warehouses: {
    type: Array,
    default: () => []
  },
  activeWarehouse: {
    type: String,
    default: ''
  },
  activeMenuKey: {
    type: String,
    default: ''
  },
  viewOnly: {
    type: Boolean,
    default: false
  },
  showSummaryEntry: {
    type: Boolean,
    default: true
  },
  showSyncConfigEntry: {
    type: Boolean,
    default: true
  }
})

const emit = defineEmits([
  'select-warehouse'
])

const handleWarehouseSelect = (index) => {
  emit('select-warehouse', index)
}
</script>

<style scoped>
.warehouse-menu {
  width: 260px;
  height: 100%;
  background-color: #fff;
  border-right: 1px solid #e4e7ed;
  display: flex;
  flex-direction: column;
}

.menu-header {
  padding: 20px;
  border-bottom: 1px solid #e4e7ed;
}

.menu-header h3 {
  margin: 0;
  font-size: 18px;
  color: #303133;
}

.warehouse-menu-list {
  border-right: none;
  flex: 1;
  min-height: 180px;
}

.warehouse-menu-list .el-menu-item {
  height: 44px;
  line-height: 44px;
}

.warehouse-menu-list .el-menu-item .el-icon {
  margin-right: 8px;
}

.summary-menu-item {
  border-top: 1px dashed #ebeef5;
  margin-top: 6px;
}

.view-only-tip {
  margin: 12px 16px 18px;
  padding: 10px 12px;
  border-radius: 8px;
  background: #f5f7fa;
  color: #606266;
  font-size: 12px;
  line-height: 1.6;
}

.sync-config-menu-item {
  border-top: 1px dashed #ebeef5;
  margin-top: 6px;
}
</style>
