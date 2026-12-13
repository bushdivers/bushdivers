import React from 'react'

const CheckBox = ({ id, value, onChange, label, error }) => {
  return (
    <div>
      <label className="inline-flex items-center">
        <input
          id={id}
          checked={value}
          onChange={onChange}
          type="checkbox"
          className="form-checkbox focus:ring-opacity-50 rounded border-gray-300 text-orange-500 shadow-sm focus:border-orange-300 focus:ring focus:ring-orange-200 focus:ring-offset-0"
        />
        {label && <span className="ml-2 text-gray-700">{label}</span>}
      </label>
      {error && <div className="text-sm text-red-500">{error}</div>}
    </div>
  )
}

export default CheckBox
