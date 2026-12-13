import React from 'react'

const ProgressBar = ({ progress }) => {
  return (
    <div className="h-2.5 w-full rounded bg-gray-200">
      <div
        className="h-2.5 rounded bg-orange-500"
        style={{ width: progress + '%' }}
      ></div>
    </div>
  )
}

export default ProgressBar
