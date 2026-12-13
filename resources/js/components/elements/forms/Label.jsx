import React from 'react'

const Label = ({ labelText, isRequired, helpText, relatedInput }) => {
  return (
    <label htmlFor={relatedInput} className="block">
      <span className="text-gray-700">{labelText}</span>
      {isRequired ? <span className="ml-1 text-red-500">*</span> : <></>}
      {helpText && (
        <span className="ml-2 text-sm text-gray-700 italic">{helpText}</span>
      )}
    </label>
  )
}

export default Label
