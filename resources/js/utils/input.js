export function allowDecimal(event, decimals = 2) {
    let value = event.target.value

    // Only numbers and decimal point
    value = value.replace(/[^0-9.]/g, '')

    // Only one decimal point
    const parts = value.split('.')

    if (parts.length > 2) {
        value = parts[0] + '.' + parts.slice(1).join('')
    }

    // Limit decimal places
    if (parts[1]?.length > decimals) {
        value = parts[0] + '.' + parts[1].slice(0, decimals)
    }

    event.target.value = value

    return value
}
