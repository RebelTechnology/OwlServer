import {
  API_END_POINT,
} from 'constants';

const fetchAuthors = () => {
  return (dispatch) => {
    dispatch({
      type: 'REQUEST_AUTHORS'
    });

    return fetch( API_END_POINT + '/authors/')
	  .then(response => {
	      if(response.ok){
		  return  response.json()
	      } else {
		  console.error('bad status:', response.status);
		  throw response;
	      }
	  })
	  .then( response => {
              dispatch({
		  type: 'RECEIVE_AUTHORS',
		  authors: response.result
              });
	  },
	 (err) => {
	     console.error(err);
	 }
     );
  }
}

export default fetchAuthors;
