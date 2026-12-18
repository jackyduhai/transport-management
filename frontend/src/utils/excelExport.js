import * as XLSX from 'xlsx'

/**
 * 导出数据为 Excel 文件
 * @param {Array} data - 数据数组
 * @param {Array} columns - 列配置 [{ key, label, formatter, width }]
 * @param {string} fileName - 文件名（不含后缀）
 */
export function exportToExcel(data, columns, fileName = '导出数据') {
  if (!data || data.length === 0) {
    import('element-plus').then(({ ElMessage }) => {
      ElMessage.warning('暂无数据可导出')
    })
    return
  }

  const headers = columns.map(col => col.label)
  const rows = data.map(row => {
    return columns.map(col => {
      let value = col.key.includes('.') || col.key.includes('[')
        ? col.key.split('.').reduce((obj, k) => obj?.[k], row)
        : row[col.key]

      if (col.formatter) {
        value = col.formatter(value, row)
      }

      return value === undefined || value === null ? '' : value
    })
  })

  const wb = XLSX.utils.book_new()
  const ws = XLSX.utils.aoa_to_sheet([headers, ...rows])

  ws['!cols'] = columns.map(col => ({ wch: col.width || 15 }))

  const range = XLSX.utils.decode_range(ws['!ref'])
  for (let C = range.s.c; C <= range.e.c; ++C) {
    const cellAddress = XLSX.utils.encode_cell({ r: 0, c: C })
    if (ws[cellAddress]) {
      ws[cellAddress].s = {
        font: { name: 'Microsoft YaHei', sz: 11, bold: true, color: { rgb: '303133' } },
        fill: { fgColor: { rgb: 'F5F7FA' } },
        alignment: { vertical: 'center', horizontal: 'center' }
      }
    }
  }

  XLSX.utils.book_append_sheet(wb, ws, 'Sheet1')
  XLSX.writeFile(wb, `${fileName}.xlsx`)
}
