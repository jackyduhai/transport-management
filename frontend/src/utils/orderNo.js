/**
 * 统一发货单号显示格式。
 *
 * 将 SYP-FH 前缀的各种变体统一为 SYP-FH-{数字}：
 *   - SYP-FH202606240471   -> SYP-FH-202606240471
 *   - SYP-FH-202606240472  -> SYP-FH-202606240472
 *   - SYPFH202606240471    -> SYP-FH-202606240471
 *   - SYP_FH_202606240471  -> SYP-FH-202606240471
 *
 * 不符合 SYP-FH 前缀规则的单号保持原样返回。
 *
 * @param {string|null|undefined} orderNo
 * @returns {string}
 */
export function formatOrderNo(orderNo) {
  if (!orderNo) return '-'

  const trimmed = String(orderNo).trim()
  if (!trimmed) return '-'

  const match = trimmed.match(/^(SYP)[\s\-_]*(FH)[\s\-_]*(\d+)$/i)
  if (match) {
    return `${match[1].toUpperCase()}-${match[2].toUpperCase()}-${match[3]}`
  }

  return trimmed
}
