import { View, Text } from 'react-native'

type props = {
    message: string
}

export const AlertMessage = ({message} : props) => {
    return(
        <View>
            <Text>Alert!!</Text>
        </View>
    )
}